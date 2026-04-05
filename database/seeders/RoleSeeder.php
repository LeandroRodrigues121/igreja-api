<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'admin', 'description' => 'Administrador com acesso total ao sistema.'],
            ['name' => 'pastor', 'description' => 'Responsavel pastoral pela igreja.'],
            ['name' => 'obreiro', 'description' => 'Obreiro com apoio operacional e ministerial.'],
            ['name' => 'discipulador', 'description' => 'Responsavel pelo acompanhamento de discipulado.'],
            ['name' => 'lider', 'description' => 'Lider principal de celula ou ministerio.'],
            ['name' => 'lider_treinamento', 'description' => 'Lider em fase de treinamento e preparacao.'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['name' => $role['name']],
                ['description' => $role['description']],
            );
        }
    }
}
