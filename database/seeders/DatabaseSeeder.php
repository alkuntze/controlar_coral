<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Só o administrador geral. Os corais (com naipes, ocasiões e perfis padrão) ele cria na tela Corais.
     */
    public function run(): void
    {
        $this->call([AdminSeeder::class]);
    }
}
