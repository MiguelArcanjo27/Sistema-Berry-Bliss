<?php

namespace App\Console\Commands;

use App\Services\SyncOutbox;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[Signature('app:sync-cloud {--bootstrap : Enfileira os dados existentes antes de sincronizar}')]
#[Description('Envia as alterações pendentes da loja local para a hospedagem')]
class SyncCloud extends Command
{
    public function handle(SyncOutbox $outbox): int
    {
        $cloudUrl = config('services.sync.cloud_url');
        $storeId = config('services.sync.store_id');
        $secret = config('services.sync.shared_secret');

        if (! is_string($cloudUrl) || $cloudUrl === '' || ! is_string($storeId) || ! Str::isUuid($storeId) || ! is_string($secret) || strlen($secret) < 32) {
            $this->error('Configure SYNC_CLOUD_URL, SYNC_STORE_ID e SYNC_SHARED_SECRET antes de sincronizar.');

            return self::FAILURE;
        }

        if (parse_url($cloudUrl, PHP_URL_SCHEME) !== 'https' && ! app()->environment('testing')) {
            $this->error('A URL da hospedagem precisa usar HTTPS.');

            return self::FAILURE;
        }

        if ($this->option('bootstrap')) {
            $count = $outbox->enqueueBootstrap();
            $this->info("{$count} registros preparados para a sincronização inicial.");
        }

        $lastQueuedId = DB::table('sync_outbox')->whereNull('sent_at')->max('id');
        if ($lastQueuedId === null) {
            $this->info('Não há alterações pendentes.');

            return self::SUCCESS;
        }

        $totalSent = 0;
        do {
            $pending = DB::table('sync_outbox')
                ->whereNull('sent_at')
                ->where('id', '<=', $lastQueuedId)
                ->orderBy('id')
                ->limit(100)
                ->get();

            if ($pending->isEmpty()) {
                break;
            }

            $events = $pending->map(fn (object $row): array => [
                'event_id' => $row->event_id,
                'entity' => $row->entity,
                'local_id' => (int) $row->local_id,
                'action' => $row->action,
                'payload' => $row->payload === null
                    ? null
                    : json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR),
            ])->all();
            $eventIds = array_column($events, 'event_id');

            try {
                $accepted = Http::acceptJson()
                    ->withToken($secret)
                    ->connectTimeout(5)
                    ->timeout(30)
                    ->post($cloudUrl, ['store_id' => $storeId, 'events' => $events])
                    ->throw()
                    ->json('accepted');
            } catch (ConnectionException|RequestException $exception) {
                $this->markFailed($pending->pluck('id')->all(), $exception->getMessage());
                $this->error('A sincronização falhou; os registros continuam pendentes para nova tentativa.');

                return self::FAILURE;
            }

            if ($accepted !== $eventIds) {
                $message = 'A hospedagem não confirmou todos os eventos enviados.';
                $this->markFailed($pending->pluck('id')->all(), $message);
                $this->error($message);

                return self::FAILURE;
            }

            DB::table('sync_outbox')->whereIn('id', $pending->pluck('id'))->update([
                'sent_at' => now(),
                'attempts' => DB::raw('attempts + 1'),
                'payload' => null,
                'last_error' => null,
                'updated_at' => now(),
            ]);
            $totalSent += count($eventIds);
        } while (true);

        $this->info($totalSent.' alterações sincronizadas.');

        return self::SUCCESS;
    }

    /**
     * @param  list<int>  $ids
     */
    private function markFailed(array $ids, string $message): void
    {
        DB::table('sync_outbox')->whereIn('id', $ids)->update([
            'attempts' => DB::raw('attempts + 1'),
            'last_error' => mb_substr($message, 0, 4000),
            'updated_at' => now(),
        ]);
    }
}
