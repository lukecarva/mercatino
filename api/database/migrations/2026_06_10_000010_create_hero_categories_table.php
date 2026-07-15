<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Desfaz as colunas adicionadas à tabela categories na migration anterior
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['abbr', 'show_in_hero']);
        });

        // Tabela dedicada às categorias do hero da home
        Schema::create('hero_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('abbr', 10)->nullable();
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('hero_categories')->insert([
            ['name' => 'Bolsas',     'slug' => 'bolsas',     'abbr' => 'BL', 'position' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Calçados',   'slug' => 'calcados',   'abbr' => 'CL', 'position' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Roupas',     'slug' => 'roupas',     'abbr' => 'RP', 'position' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Acessórios', 'slug' => 'acessorios', 'abbr' => 'AC', 'position' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Streetwear', 'slug' => 'streetwear', 'abbr' => 'SW', 'position' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Joias',      'slug' => 'joias',      'abbr' => 'JL', 'position' => 6, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Óculos',     'slug' => 'oculos',     'abbr' => 'OC', 'position' => 7, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Perfumes',   'slug' => 'perfumes',   'abbr' => 'PF', 'position' => 8, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_categories');

        Schema::table('categories', function (Blueprint $table) {
            $table->string('abbr', 10)->nullable()->after('icon');
            $table->boolean('show_in_hero')->default(false)->after('abbr');
        });
    }
};
