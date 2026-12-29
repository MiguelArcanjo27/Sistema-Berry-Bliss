<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_contains_the_client_brand_and_installation_settings(): void
    {
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('name', 'Berry Bliss')
            ->assertJsonPath('short_name', 'Berry Bliss')
            ->assertJsonPath('start_url', '/login')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('icons.0.type', 'image/webp');
    }

    public function test_login_and_authenticated_pages_offer_the_branded_pwa(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
            ->assertSee('Berry Bliss')
            ->assertSee('data-pwa-install', false)
            ->assertSee('assets/app-', false);

        $user = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
            ->assertSee('Berry Bliss')
            ->assertSee('data-pwa-install', false)
            ->assertSee('assets/app-', false);
    }
}
