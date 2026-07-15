<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Roupas Femininas', 'icon' => '👗', 'position' => 1, 'children' => [
                'Vestidos', 'Blusas', 'Calças', 'Saias', 'Jaquetas', 'Lingerie',
            ]],
            ['name' => 'Roupas Masculinas', 'icon' => '👔', 'position' => 2, 'children' => [
                'Camisetas', 'Camisas', 'Calças', 'Shorts', 'Jaquetas',
            ]],
            ['name' => 'Calçados', 'icon' => '👟', 'position' => 3, 'children' => [
                'Tênis', 'Sapatos', 'Sandálias', 'Botas', 'Mocassins',
            ]],
            ['name' => 'Bolsas e Acessórios', 'icon' => '👜', 'position' => 4, 'children' => [
                'Bolsas', 'Cintos', 'Carteiras', 'Chapéus', 'Óculos', 'Joias',
            ]],
            ['name' => 'Infantil', 'icon' => '🧸', 'position' => 5, 'children' => [
                'Roupas Bebê', 'Roupas Criança', 'Calçados Infantis',
            ]],
            ['name' => 'Casa e Decoração', 'icon' => '🏠', 'position' => 6, 'children' => [
                'Decoração', 'Cama e Mesa', 'Utilidades',
            ]],
        ];

        foreach ($categories as $data) {
            $children = $data['children'] ?? [];
            unset($data['children']);

            $parent = Category::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($data['name'])],
                array_merge($data, ['is_active' => true])
            );

            foreach (array_values($children) as $i => $childName) {
                Category::updateOrCreate(
                    ['slug' => \Illuminate\Support\Str::slug($childName) . '-' . $parent->id],
                    [
                        'parent_id' => $parent->id,
                        'name'      => $childName,
                        'position'  => $i + 1,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
