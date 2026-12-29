<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Mantém a instalação sem dados fictícios.
     * O primeiro administrador será cadastrado pelo próprio responsável
     * no primeiro acesso à tela de login.
     */
    public function run(): void
    {
        // Nenhum usuário, cliente, produto ou fornecedor é inserido automaticamente.
    }
}
