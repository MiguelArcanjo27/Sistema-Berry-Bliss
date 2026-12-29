<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfflineAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_local_styles_without_remote_css_dependencies(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('assets/app-', false)
            ->assertDontSee('cdn.tailwindcss.com')
            ->assertDontSee('fonts.googleapis.com');
    }

    public function test_authenticated_dashboard_keeps_core_content_available_without_chart_cdn(): void
    {
        $user = User::factory()->create(['perfil' => 'admin']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('assets/app-', false)
            ->assertSee('window.chartReady', false)
            ->assertSee('script.async = true', false)
            ->assertSee('chart-7d-offline', false)
            ->assertDontSee('cdn.tailwindcss.com')
            ->assertDontSee('fonts.googleapis.com');
    }

    public function test_product_page_contains_a_visible_warning_for_reconciled_stock_conflicts(): void
    {
        $user = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($user)
            ->get('/produtos')
            ->assertOk()
            ->assertSee('p.sync_conflict ?', false)
            ->assertSee('Conflito: estoque negativo conciliado', false);
    }
}
