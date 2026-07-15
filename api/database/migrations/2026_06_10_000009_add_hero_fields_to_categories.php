<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('abbr', 10)->nullable()->after('icon');
            $table->boolean('show_in_hero')->default(false)->after('abbr');
        });

        // Seed das 8 categorias do hero (upsert para não duplicar)
        $now = now();
        $categories = [
            ['name' => 'Bolsas',      'slug' => 'bolsas',     'abbr' => 'BL', 'position' => 1],
            ['name' => 'Calçados',    'slug' => 'calcados',   'abbr' => 'CL', 'position' => 2],
            ['name' => 'Roupas',      'slug' => 'roupas',     'abbr' => 'RP', 'position' => 3],
            ['name' => 'Acessórios',  'slug' => 'acessorios', 'abbr' => 'AC', 'position' => 4],
            ['name' => 'Streetwear',  'slug' => 'streetwear', 'abbr' => 'SW', 'position' => 5],
            ['name' => 'Joias',       'slug' => 'joias',      'abbr' => 'JL', 'position' => 6],
            ['name' => 'Óculos',      'slug' => 'oculos',     'abbr' => 'OC', 'position' => 7],
            ['name' => 'Perfumes',    'slug' => 'perfumes',   'abbr' => 'PF', 'position' => 8],
        ];

        foreach ($categories as $cat) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $cat['slug']],
                [
                    'name'         => $cat['name'],
                    'abbr'         => $cat['abbr'],
                    'show_in_hero' => true,
                    'is_active'    => true,
                    'position'     => $cat['position'],
                    'updated_at'   => $now,
                    'created_at'   => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['abbr', 'show_in_hero']);
        });
    }
};
