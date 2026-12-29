<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SyncImporter
{
    /**
     * @param  array<string, mixed>  $event
     */
    public function import(string $storeId, array $event): void
    {
        DB::transaction(function () use ($storeId, $event): void {
            $alreadyReceived = DB::table('sync_receipts')
                ->where('store_id', $storeId)
                ->where('event_id', $event['event_id'])
                ->exists();

            if ($alreadyReceived) {
                return;
            }

            $mapping = DB::table('sync_records')
                ->where('store_id', $storeId)
                ->where('entity', $event['entity'])
                ->where('local_id', $event['local_id'])
                ->lockForUpdate()
                ->first();

            if ($event['action'] === 'delete') {
                $this->delete($storeId, $event, $mapping);
            } else {
                $this->upsert($storeId, $event, $mapping);
            }

            DB::table('sync_receipts')->insert([
                'store_id' => $storeId,
                'event_id' => $event['event_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function delete(string $storeId, array $event, ?object $mapping): void
    {
        if ($mapping === null) {
            return;
        }

        $entity = $event['entity'];
        $remoteId = (int) $mapping->remote_id;

        if ($entity === 'produtos' && (
            DB::table('venda_itens')->where('produto_id', $remoteId)->exists()
            || DB::table('movimentos')->where('produto_id', $remoteId)->exists()
        )) {
            DB::table('produtos')->where('id', $remoteId)->update(['ativo' => false]);

            return;
        }

        if ($entity === 'fornecedores' && DB::table('produtos')->where('fornecedor_id', $remoteId)->exists()) {
            return;
        }

        DB::table($entity)->where('id', $remoteId)->delete();
        DB::table('sync_records')->where('id', $mapping->id)->delete();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function upsert(string $storeId, array $event, ?object $mapping): void
    {
        $entity = $event['entity'];
        $payload = $event['payload'];
        $sourceStock = null;

        if ($entity === 'caixas') {
            // A cópia hospedada mantém o próprio caixa aberto durante a sincronização local.
            $payload['aberto'] = null;
        } elseif ($entity === 'produtos') {
            $sourceStock = (float) $payload['estoque'];
            $payload['fornecedor_id'] = ($payload['fornecedor_id'] ?? null) === null
                ? null
                : $this->remoteId($storeId, 'fornecedores', (int) $payload['fornecedor_id']);
        } elseif ($entity === 'vendas') {
            $payload['caixa_id'] = $this->remoteId($storeId, 'caixas', (int) $payload['caixa_id']);
            $payload['user_id'] = $this->userId($payload['operador_email']);
            $items = $payload['itens'];
            unset($payload['itens'], $payload['operador_email']);
        } elseif ($entity === 'movimentos') {
            $payload['produto_id'] = $this->remoteId($storeId, 'produtos', (int) $payload['produto_id']);
            $payload['user_id'] = $this->userId($payload['operador_email']);
            unset($payload['operador_email']);
        }

        if ($entity === 'produtos') {
            $payload = $this->upsertProduct($storeId, $event, $mapping, $payload, $sourceStock);
        } else {
            $remoteId = $mapping
                ? (int) $mapping->remote_id
                : DB::table($entity)->insertGetId($payload);

            if ($mapping) {
                DB::table($entity)->where('id', $remoteId)->update($payload);
            }

            if ($entity === 'vendas') {
                DB::table('venda_itens')->where('venda_id', $remoteId)->delete();
                foreach ($items as $item) {
                    DB::table('venda_itens')->insert([
                        'venda_id' => $remoteId,
                        'produto_id' => $this->remoteId($storeId, 'produtos', (int) $item['produto_id']),
                        'qtd' => $item['qtd'],
                        'preco' => $item['preco'],
                    ]);
                }
            }

            if (! $mapping) {
                DB::table('sync_records')->insert([
                    'store_id' => $storeId,
                    'entity' => $entity,
                    'local_id' => $event['local_id'],
                    'remote_id' => $remoteId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function upsertProduct(string $storeId, array $event, ?object $mapping, array $payload, float $sourceStock): array
    {
        if ($mapping) {
            $remoteId = (int) $mapping->remote_id;
            $currentStock = (float) DB::table('produtos')->where('id', $remoteId)->value('estoque');
            $reconciledStock = round($currentStock + ($sourceStock - (float) $mapping->source_stock), 3);
            $payload['estoque'] = $reconciledStock;
            $payload['sync_conflict'] = $reconciledStock < 0;

            DB::table('produtos')->where('id', $remoteId)->update($payload);
            DB::table('sync_records')->where('id', $mapping->id)->update([
                'source_stock' => $sourceStock,
                'updated_at' => now(),
            ]);

            return $payload;
        }

        $payload['sync_conflict'] = $sourceStock < 0;
        $remoteId = DB::table('produtos')->insertGetId($payload);
        DB::table('sync_records')->insert([
            'store_id' => $storeId,
            'entity' => 'produtos',
            'local_id' => $event['local_id'],
            'remote_id' => $remoteId,
            'source_stock' => $sourceStock,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $payload;
    }

    private function remoteId(string $storeId, string $entity, int $localId): int
    {
        $remoteId = DB::table('sync_records')
            ->where('store_id', $storeId)
            ->where('entity', $entity)
            ->where('local_id', $localId)
            ->value('remote_id');

        abort_if($remoteId === null, 409, "Registro sincronizado dependente não encontrado: {$entity} #{$localId}.");

        return (int) $remoteId;
    }

    private function userId(?string $email): ?int
    {
        if ($email === null || $email === '') {
            return null;
        }

        $userId = DB::table('users')->where('email', $email)->value('id');

        return $userId === null ? null : (int) $userId;
    }
}
