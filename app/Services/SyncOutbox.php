<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class SyncOutbox
{
    public const ENTITIES = ['fornecedores', 'clientes', 'produtos', 'caixas', 'vendas', 'movimentos'];

    public function recordCurrent(string $entity, int $localId): void
    {
        abort_unless(in_array($entity, self::ENTITIES, true), 404);

        $payload = match ($entity) {
            'fornecedores' => $this->row($entity, $localId, ['nome', 'cnpj', 'contato', 'telefone', 'email', 'endereco']),
            'clientes' => $this->row($entity, $localId, ['nome', 'cpf_cnpj', 'telefone', 'email', 'endereco', 'pontos']),
            'produtos' => $this->row($entity, $localId, ['nome', 'barcode', 'sku', 'categoria', 'unidade', 'custo', 'venda', 'estoque', 'minimo', 'fornecedor_id', 'ativo']),
            'caixas' => $this->row($entity, $localId, ['aberto', 'abertura', 'valor_real', 'obs', 'aberto_em', 'fechado_em']),
            'vendas' => $this->sale($localId),
            'movimentos' => $this->movement($localId),
        };

        $this->insert($entity, $localId, 'upsert', $payload);
    }

    public function recordDeleted(string $entity, int $localId): void
    {
        abort_unless(in_array($entity, self::ENTITIES, true), 404);

        $this->insert($entity, $localId, 'delete', null);
    }

    public function enqueueBootstrap(): int
    {
        $count = 0;

        foreach (self::ENTITIES as $entity) {
            foreach (DB::table($entity)->orderBy('id')->pluck('id') as $localId) {
                $this->recordCurrent($entity, (int) $localId);
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function row(string $entity, int $localId, array $fields): array
    {
        $row = DB::table($entity)->where('id', $localId)->first($fields);

        if ($row === null) {
            throw new LogicException("Não foi possível preparar a sincronização de {$entity} #{$localId}.");
        }

        return (array) $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function sale(int $localId): array
    {
        $sale = $this->row('vendas', $localId, ['caixa_id', 'cliente', 'subtotal', 'desconto', 'total', 'forma', 'status', 'pago', 'troco', 'criada', 'user_id']);
        $userId = $sale['user_id'];
        unset($sale['user_id']);
        $sale['operador_email'] = $userId ? DB::table('users')->where('id', $userId)->value('email') : null;
        $sale['itens'] = DB::table('venda_itens')
            ->where('venda_id', $localId)
            ->orderBy('id')
            ->get(['produto_id', 'qtd', 'preco'])
            ->map(fn (object $item): array => (array) $item)
            ->all();

        return $sale;
    }

    /**
     * @return array<string, mixed>
     */
    private function movement(int $localId): array
    {
        $movement = $this->row('movimentos', $localId, ['produto_id', 'tipo', 'qtd', 'antes', 'depois', 'ref', 'criado', 'user_id']);
        $userId = $movement['user_id'];
        unset($movement['user_id']);
        $movement['operador_email'] = $userId ? DB::table('users')->where('id', $userId)->value('email') : null;

        return $movement;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function insert(string $entity, int $localId, string $action, ?array $payload): void
    {
        DB::table('sync_outbox')->insert([
            'event_id' => (string) Str::uuid(),
            'entity' => $entity,
            'local_id' => $localId,
            'action' => $action,
            'payload' => $payload === null ? null : json_encode($payload, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
