<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudSyncTest extends TestCase
{
    use RefreshDatabase;

    private const STORE_ID = '19c4e12a-f25b-41c1-8a5c-7f01d9444c52';

    private const SECRET = 'this-is-a-test-secret-with-at-least-32-characters';

    public function test_import_rejects_requests_without_a_valid_bearer_token(): void
    {
        $this->configureSync();

        $this->postJson('/api/sync/import', [
            'store_id' => self::STORE_ID,
            'events' => [],
        ])->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer wrong-token')
            ->postJson('/api/sync/import', [
                'store_id' => self::STORE_ID,
                'events' => [],
            ])
            ->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer '.self::SECRET)
            ->postJson('/api/sync/import', [
                'store_id' => 'f8a2e734-dd3a-4670-b072-208481002d0f',
                'events' => [],
            ])
            ->assertForbidden();
    }

    public function test_import_preserves_sales_and_items_when_the_same_batch_is_retried(): void
    {
        $this->configureSync();
        $openCloudCashierId = DB::table('caixas')->insertGetId([
            'aberto' => 1,
            'abertura' => 50,
            'aberto_em' => '2026-12-29 08:00:00',
        ]);

        $events = [
            [
                'event_id' => '3bdc7c12-5e14-45c7-8f08-1e08ef1bc410',
                'entity' => 'produtos',
                'local_id' => 17,
                'action' => 'upsert',
                'payload' => $this->productPayload(5),
            ],
            [
                'event_id' => '5a8f0f58-daf5-4f36-a860-004e0f7aed64',
                'entity' => 'caixas',
                'local_id' => 6,
                'action' => 'upsert',
                'payload' => [
                    'aberto' => true,
                    'abertura' => 100,
                    'valor_real' => null,
                    'obs' => null,
                    'aberto_em' => '2026-12-29 09:00:00',
                    'fechado_em' => null,
                ],
            ],
            [
                'event_id' => 'bf8e0c15-a090-4818-9d7d-4c214d4bdd91',
                'entity' => 'vendas',
                'local_id' => 82,
                'action' => 'upsert',
                'payload' => [
                    'caixa_id' => 6,
                    'cliente' => 'Cliente local',
                    'subtotal' => 10,
                    'desconto' => 0,
                    'total' => 10,
                    'forma' => 'pix',
                    'status' => 'concluida',
                    'pago' => 10,
                    'troco' => 0,
                    'criada' => '2026-12-29 09:15:00',
                    'operador_email' => null,
                    'itens' => [['produto_id' => 17, 'qtd' => 2, 'preco' => 5]],
                ],
            ],
        ];

        $this->import($events)
            ->assertOk()
            ->assertJsonPath('accepted', array_column($events, 'event_id'));

        $this->import($events)
            ->assertOk()
            ->assertJsonPath('accepted', array_column($events, 'event_id'));

        $this->assertDatabaseCount('vendas', 1);
        $this->assertDatabaseCount('venda_itens', 1);
        $this->assertDatabaseHas('vendas', ['cliente' => 'Cliente local', 'total' => 10]);
        $this->assertDatabaseHas('caixas', ['id' => $openCloudCashierId, 'aberto' => 1]);

        $mirroredCashierId = DB::table('sync_records')
            ->where('store_id', self::STORE_ID)
            ->where('entity', 'caixas')
            ->where('local_id', 6)
            ->value('remote_id');
        $this->assertDatabaseHas('caixas', ['id' => $mirroredCashierId, 'aberto' => null]);
    }

    public function test_import_marks_negative_stock_created_by_concurrent_sales(): void
    {
        $this->configureSync();
        $firstEvent = [
            'event_id' => '15556474-7e27-4e50-ae3f-a40b6c69942e',
            'entity' => 'produtos',
            'local_id' => 3,
            'action' => 'upsert',
            'payload' => $this->productPayload(5),
        ];

        $this->import([$firstEvent])->assertOk();

        $remoteId = DB::table('sync_records')
            ->where('store_id', self::STORE_ID)
            ->where('entity', 'produtos')
            ->where('local_id', 3)
            ->value('remote_id');
        DB::table('produtos')->where('id', $remoteId)->update(['estoque' => 1]);

        $secondEvent = $firstEvent;
        $secondEvent['event_id'] = '81d4f8d7-249b-4213-9aa9-f09e0ace5906';
        $secondEvent['payload']['estoque'] = 3;
        $this->import([$secondEvent])->assertOk();

        $this->assertDatabaseHas('produtos', [
            'id' => $remoteId,
            'estoque' => -1,
            'sync_conflict' => true,
        ]);
    }

    public function test_local_product_changes_are_recorded_in_dependency_order(): void
    {
        $admin = User::factory()->create(['perfil' => 'admin']);

        $this->actingAs($admin)
            ->postJson('/api/dados/produtos', [
                'nome' => 'Açaí 300ml',
                'custo' => 2.50,
                'venda' => 5,
                'estoque' => 4,
                'minimo' => 1,
                'fornecedor_id' => null,
                'ativo' => true,
            ])
            ->assertOk();

        $this->assertSame(
            ['produtos', 'movimentos'],
            DB::table('sync_outbox')->orderBy('id')->pluck('entity')->all()
        );
    }

    public function test_sync_command_marks_events_sent_only_after_cloud_confirmation(): void
    {
        $this->configureSync();
        config()->set('services.sync.cloud_url', 'https://cloud.example/api/sync/import');
        $eventId = '4ec44c88-abd0-44a4-aea5-eeb09559079e';
        DB::table('sync_outbox')->insert([
            'event_id' => $eventId,
            'entity' => 'clientes',
            'local_id' => 7,
            'action' => 'upsert',
            'payload' => json_encode([
                'nome' => 'Cliente',
                'cpf_cnpj' => null,
                'telefone' => null,
                'email' => null,
                'endereco' => null,
                'pontos' => 0,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cloud.example/api/sync/import' => Http::response(['accepted' => [$eventId]]),
        ]);

        $this->artisan('app:sync-cloud')
            ->expectsOutput('1 alterações sincronizadas.')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer '.self::SECRET)
            && $request->data()['events'][0]['event_id'] === $eventId);
        $this->assertDatabaseHas('sync_outbox', [
            'event_id' => $eventId,
            'attempts' => 1,
            'payload' => null,
        ]);
        $this->assertNotNull(DB::table('sync_outbox')->where('event_id', $eventId)->value('sent_at'));
    }

    public function test_sync_command_keeps_events_pending_when_the_cloud_is_offline(): void
    {
        $this->configureSync();
        config()->set('services.sync.cloud_url', 'https://cloud.example/api/sync/import');
        $eventId = '51f1a9f5-d5c5-401a-89b8-58173c63a026';
        DB::table('sync_outbox')->insert([
            'event_id' => $eventId,
            'entity' => 'clientes',
            'local_id' => 9,
            'action' => 'delete',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cloud.example/api/sync/import' => Http::failedConnection(),
        ]);

        $this->artisan('app:sync-cloud')
            ->expectsOutput('A sincronização falhou; os registros continuam pendentes para nova tentativa.')
            ->assertFailed();

        $this->assertDatabaseHas('sync_outbox', [
            'event_id' => $eventId,
            'attempts' => 1,
            'sent_at' => null,
        ]);
    }

    public function test_sync_command_drains_pending_events_in_batches_of_one_hundred(): void
    {
        $this->configureSync();
        config()->set('services.sync.cloud_url', 'https://cloud.example/api/sync/import');

        for ($id = 1; $id <= 101; $id++) {
            DB::table('sync_outbox')->insert([
                'event_id' => sprintf('00000000-0000-4000-8000-%012d', $id),
                'entity' => 'clientes',
                'local_id' => $id,
                'action' => 'delete',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Http::preventStrayRequests();
        Http::fake([
            'https://cloud.example/api/sync/import' => fn (Request $request) => Http::response([
                'accepted' => array_column($request->data()['events'], 'event_id'),
            ]),
        ]);

        $this->artisan('app:sync-cloud')->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertSame(101, DB::table('sync_outbox')->whereNotNull('sent_at')->count());
    }

    /**
     * @param  list<array<string, mixed>>  $events
     */
    private function import(array $events)
    {
        return $this->withHeader('Authorization', 'Bearer '.self::SECRET)
            ->postJson('/api/sync/import', [
                'store_id' => self::STORE_ID,
                'events' => $events,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function productPayload(int $stock): array
    {
        return [
            'nome' => 'Produto sincronizado',
            'barcode' => null,
            'sku' => null,
            'categoria' => 'Açaí',
            'unidade' => 'un',
            'custo' => 2,
            'venda' => 5,
            'estoque' => $stock,
            'minimo' => 1,
            'fornecedor_id' => null,
            'ativo' => true,
        ];
    }

    private function configureSync(): void
    {
        config()->set('services.sync.store_id', self::STORE_ID);
        config()->set('services.sync.shared_secret', self::SECRET);
        config()->set('services.sync.allowed_store_id', self::STORE_ID);
    }
}
