<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_error_directs_first_setup_to_the_protected_web_flow(): void
    {
        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'SafePassword123',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nenhuma conta cadastrada. O responsável deve configurar o primeiro administrador pela tela de login.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_operator_is_forbidden_from_custom_report_dates(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($operator)
            ->getJson('/api/painel?ate=2099-12-31')
            ->assertForbidden();
    }

    public function test_admin_cannot_request_a_reversed_report_period(): void
    {
        $admin = User::factory()->create(['perfil' => 'admin']);

        $this->actingAs($admin)
            ->getJson('/api/painel?de=2099-02-01&ate=2099-01-01')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'A data inicial deve ser anterior ou igual à data final.');
    }

    public function test_product_listing_does_not_expose_cost_or_supplier_to_operator(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);
        DB::table('produtos')->insert([
            'nome' => 'Produto de teste',
            'custo' => 2.50,
            'venda' => 5.00,
            'estoque' => -1,
            'minimo' => 1,
            'ativo' => true,
            'sync_conflict' => true,
        ]);

        $this->actingAs($operator)
            ->getJson('/api/dados/produtos')
            ->assertOk()
            ->assertJsonPath('0.nome', 'Produto de teste')
            ->assertJsonPath('0.sync_conflict', 1)
            ->assertJsonMissingPath('0.custo')
            ->assertJsonMissingPath('0.fornecedor_id');
    }

    public function test_invalid_cash_action_is_rejected_without_creating_a_cash_register(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($operator)
            ->postJson('/api/caixa', ['acao' => 'invalid', 'valor' => 100])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('acao');

        $this->assertDatabaseCount('caixas', 0);
    }

    public function test_fiado_payment_method_is_rejected(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($operator)
            ->postJson('/api/vendas', [
                'itens' => [1 => 1],
                'forma' => 'fiado',
                'cliente' => 'Cliente de teste',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('forma');

        $this->assertDatabaseCount('vendas', 0);
    }

    public function test_customer_loyalty_points_are_persisted(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);
        $customerId = DB::table('clientes')->insertGetId(['nome' => 'Cliente de teste']);

        $this->actingAs($operator)
            ->postJson("/api/clientes/{$customerId}/pontos", ['delta' => 1])
            ->assertOk()
            ->assertJsonPath('pontos', 1);

        $this->assertDatabaseHas('clientes', ['id' => $customerId, 'pontos' => 1]);
        $this->actingAs($operator)
            ->getJson('/api/dados/clientes')
            ->assertOk()
            ->assertJsonPath('0.pontos', 1);
    }

    public function test_customer_cannot_set_loyalty_points_through_the_general_update_endpoint(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($operator)
            ->postJson('/api/dados/clientes', [
                'nome' => 'Cliente de teste',
                'pontos' => 10,
            ])
            ->assertOk();

        $this->assertDatabaseHas('clientes', ['nome' => 'Cliente de teste', 'pontos' => 0]);
    }

    public function test_customer_loyalty_points_cannot_be_decremented_below_zero(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);
        $customerId = DB::table('clientes')->insertGetId(['nome' => 'Cliente de teste']);

        $this->actingAs($operator)
            ->postJson("/api/clientes/{$customerId}/pontos", ['delta' => -1])
            ->assertUnprocessable();

        $this->assertDatabaseHas('clientes', ['id' => $customerId, 'pontos' => 0]);
    }

    public function test_product_stock_update_uses_the_locked_database_value(): void
    {
        $admin = User::factory()->create(['perfil' => 'admin']);
        $productId = DB::table('produtos')->insertGetId([
            'nome' => 'Produto de teste',
            'custo' => 2.50,
            'venda' => 5.00,
            'estoque' => 5,
            'minimo' => 1,
            'ativo' => true,
        ]);

        $this->actingAs($admin)
            ->postJson('/api/dados/produtos', [
                'id' => $productId,
                'nome' => 'Produto de teste',
                'custo' => 2.50,
                'venda' => 5.00,
                'estoque' => 7,
                'estoque_original' => 999,
                'minimo' => 1,
                'ativo' => 1,
            ])
            ->assertOk();

        $this->assertDatabaseHas('produtos', ['id' => $productId, 'estoque' => 7]);
        $this->assertDatabaseHas('movimentos', [
            'produto_id' => $productId,
            'user_id' => $admin->id,
            'tipo' => 'entrada',
            'qtd' => 2,
            'antes' => 5,
            'depois' => 7,
        ]);
    }

    public function test_operator_can_create_a_product_but_cannot_update_or_delete_it(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($operator)
            ->postJson('/api/dados/produtos', [
                'nome' => 'Novo produto',
                'categoria' => 'Açaí',
                'unidade' => 'un',
                'custo' => 2.50,
                'venda' => 5.00,
                'estoque' => 10,
                'minimo' => 1,
                'ativo' => 1,
            ])
            ->assertOk();

        $productId = DB::table('produtos')->where('nome', 'Novo produto')->value('id');

        $this->assertNotNull($productId);
        $this->assertDatabaseHas('produtos', [
            'id' => $productId,
            'nome' => 'Novo produto',
            'estoque' => 10,
        ]);

        $this->actingAs($operator)
            ->postJson('/api/dados/produtos', [
                'id' => $productId,
                'nome' => 'Produto alterado',
                'custo' => 2.50,
                'venda' => 5.00,
                'estoque' => 10,
                'minimo' => 1,
                'ativo' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($operator)
            ->deleteJson("/api/dados/produtos/{$productId}")
            ->assertForbidden();

        $this->assertDatabaseHas('produtos', [
            'id' => $productId,
            'nome' => 'Novo produto',
        ]);
    }

    public function test_sale_and_stock_movement_record_the_authenticated_operator(): void
    {
        $operator = User::factory()->create(['perfil' => 'operador']);
        $cashId = DB::table('caixas')->insertGetId([
            'aberto' => 1,
            'abertura' => 0,
            'aberto_em' => now(),
        ]);
        $productId = DB::table('produtos')->insertGetId([
            'nome' => 'Produto de teste',
            'custo' => 2.50,
            'venda' => 5.00,
            'estoque' => 5,
            'minimo' => 1,
            'ativo' => true,
        ]);

        $response = $this->actingAs($operator)
            ->postJson('/api/vendas', [
                'itens' => [$productId => 1],
                'forma' => 'pix',
            ])
            ->assertOk();

        $this->assertDatabaseHas('vendas', [
            'id' => $response->json('id'),
            'caixa_id' => $cashId,
            'user_id' => $operator->id,
        ]);
        $this->assertDatabaseHas('movimentos', [
            'produto_id' => $productId,
            'user_id' => $operator->id,
            'ref' => 'Venda #'.$response->json('id'),
        ]);
        $this->getJson('/api/caixa')
            ->assertOk()
            ->assertJsonPath('vendas.0.operador', $operator->name);
    }
}
