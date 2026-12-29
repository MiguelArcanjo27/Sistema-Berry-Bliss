<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSetupControllerTest extends TestCase
{
    use RefreshDatabase;

    private const SETUP_SECRET = 'test-setup-secret-with-more-than-thirty-two-characters';

    public function test_login_shows_the_setup_link_only_when_a_strong_secret_is_configured(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('administrator.setup'))
            ->assertSee('Configurar o primeiro administrador')
            ->assertDontSee(self::SETUP_SECRET);

        $this->get(route('administrator.setup'))
            ->assertOk()
            ->assertSee('Código secreto do servidor')
            ->assertDontSee(self::SETUP_SECRET);

        config(['auth.admin_setup_secret' => 'short']);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('administrator.setup'));

        $this->get(route('administrator.setup'))
            ->assertNotFound();
    }

    public function test_setup_page_is_unavailable_without_a_server_secret(): void
    {
        config(['auth.admin_setup_secret' => null]);

        $this->get(route('administrator.setup'))
            ->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_setup_secret_is_rejected_without_creating_an_account_or_flashing_the_secret(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);

        $this->from(route('administrator.setup'))
            ->post(route('administrator.setup.store'), $this->setupData([
                'setup_secret' => 'wrong-secret',
            ]))
            ->assertRedirect(route('administrator.setup'))
            ->assertSessionHasErrors('setup_secret');

        $this->assertNull(session()->getOldInput('setup_secret'));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_valid_setup_creates_a_hashed_administrator_and_closes_setup(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);

        $this->post(route('administrator.setup.store'), $this->setupData())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Administrador criado. Entre com seu e-mail e senha.');

        $administrator = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('admin', $administrator->perfil);
        $this->assertTrue(Hash::check('SafePassword123', $administrator->password));
        $this->assertDatabaseCount('users', 1);

        $this->get(route('administrator.setup'))
            ->assertNotFound();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('administrator.setup'));
    }

    public function test_setup_rejects_mismatched_password_confirmation(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);

        $this->from(route('administrator.setup'))
            ->post(route('administrator.setup.store'), $this->setupData([
                'password_confirmation' => 'DifferentPassword123',
            ]))
            ->assertRedirect(route('administrator.setup'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_rejects_an_email_that_is_already_in_use(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);
        User::factory()->create([
            'email' => 'admin@example.com',
            'perfil' => 'operador',
        ]);

        $this->from(route('administrator.setup'))
            ->post(route('administrator.setup.store'), $this->setupData())
            ->assertRedirect(route('administrator.setup'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseMissing('users', ['perfil' => 'admin']);
    }

    public function test_setup_is_unavailable_after_an_administrator_already_exists(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);
        User::factory()->create(['perfil' => 'admin']);

        $this->get(route('administrator.setup'))
            ->assertNotFound();

        $this->post(route('administrator.setup.store'), $this->setupData())
            ->assertNotFound();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('administrator.setup'));
    }

    public function test_setup_logs_out_an_existing_operator_so_the_new_administrator_can_sign_in(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);
        $operator = User::factory()->create(['perfil' => 'operador']);

        $this->actingAs($operator)
            ->post(route('administrator.setup.store'), $this->setupData())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Administrador criado. Entre com seu e-mail e senha.');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'perfil' => 'admin',
        ]);
    }

    public function test_setup_throttles_repeated_invalid_secrets(): void
    {
        config(['auth.admin_setup_secret' => self::SETUP_SECRET]);
        $invalidSetupData = $this->setupData(['setup_secret' => 'wrong-secret']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('administrator.setup.store'), $invalidSetupData)
                ->assertSessionHasErrors('setup_secret');
        }

        $this->post(route('administrator.setup.store'), $invalidSetupData)
            ->assertTooManyRequests();

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function setupData(array $overrides = []): array
    {
        return array_merge([
            'setup_secret' => self::SETUP_SECRET,
            'name' => 'Berry Admin',
            'email' => 'admin@example.com',
            'password' => 'SafePassword123',
            'password_confirmation' => 'SafePassword123',
        ], $overrides);
    }
}
