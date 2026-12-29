<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_the_first_administrator_with_a_hashed_password(): void
    {
        $password = 'SafePassword123';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nome do administrador', 'Berry Admin')
            ->expectsQuestion('E-mail do administrador', 'admin@example.com')
            ->expectsQuestion('Senha (mínimo 8 caracteres)', $password)
            ->expectsQuestion('Confirme a senha', $password)
            ->expectsOutput('Administrador inicial criado com sucesso.')
            ->assertExitCode(Command::SUCCESS);

        $admin = DB::table('users')->where('email', 'admin@example.com')->first();

        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->perfil);
        $this->assertTrue(Hash::check($password, $admin->password));
    }

    public function test_command_refuses_to_create_another_administrator(): void
    {
        User::factory()->create(['perfil' => 'admin']);

        $this->artisan('app:create-admin')
            ->expectsOutput('Já existe um administrador cadastrado.')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_command_does_not_create_an_account_when_passwords_do_not_match(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nome do administrador', 'Berry Admin')
            ->expectsQuestion('E-mail do administrador', 'admin@example.com')
            ->expectsQuestion('Senha (mínimo 8 caracteres)', 'SafePassword123')
            ->expectsQuestion('Confirme a senha', 'DifferentPassword123')
            ->expectsOutput('A confirmação da senha não corresponde.')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_public_login_cannot_create_the_first_administrator(): void
    {
        $this->postJson('/api/login', [
            'email' => 'attacker@example.com',
            'password' => 'SafePassword123',
            'perfil_escolhido' => 'admin',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nenhuma conta cadastrada. Execute php artisan app:create-admin no servidor para criar o primeiro administrador.');

        $this->assertDatabaseCount('users', 0);
    }
}
