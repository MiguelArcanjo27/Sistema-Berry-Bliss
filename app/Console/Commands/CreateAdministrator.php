<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('app:create-admin')]
#[Description('Cria a conta do primeiro administrador')]
class CreateAdministrator extends Command
{
    public function handle(): int
    {
        if (DB::table('users')->where('perfil', 'admin')->exists()) {
            $this->error('Já existe um administrador cadastrado.');

            return self::FAILURE;
        }

        $dados = [
            'name' => trim((string) $this->ask('Nome do administrador')),
            'email' => strtolower(trim((string) $this->ask('E-mail do administrador'))),
            'password' => (string) $this->secret('Senha (mínimo 8 caracteres)'),
        ];
        $confirmacao = (string) $this->secret('Confirme a senha');

        $validacao = Validator::make($dados, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validacao->fails()) {
            foreach ($validacao->errors()->all() as $erro) {
                $this->error($erro);
            }

            return self::FAILURE;
        }

        if (! hash_equals($dados['password'], $confirmacao)) {
            $this->error('A confirmação da senha não corresponde.');

            return self::FAILURE;
        }

        $criado = DB::transaction(function () use ($dados): bool {
            if (DB::table('users')->where('perfil', 'admin')->lockForUpdate()->exists()) {
                return false;
            }

            DB::table('users')->insert([
                'name' => $dados['name'],
                'email' => $dados['email'],
                'password' => Hash::make($dados['password']),
                'perfil' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        });

        if (! $criado) {
            $this->error('Já existe um administrador cadastrado.');

            return self::FAILURE;
        }

        $this->info('Administrador inicial criado com sucesso.');

        return self::SUCCESS;
    }
}
