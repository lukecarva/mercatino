<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            CategoriesSeeder::class,
            BrandsSeeder::class,
            AdminUserSeeder::class,
        ]);

        // Dados de demonstração (loja navegável) — nunca em produção.
        if (! app()->environment('production')) {
            $this->call(DemoSeeder::class);
        }
    }
}
