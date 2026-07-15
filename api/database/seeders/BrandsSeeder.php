<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandsSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Zara', 'H&M', 'Renner', 'C&A', 'Riachuelo',
            'Farm', 'Animale', 'Forum', 'Shoulder', 'Dudalina',
            'Nike', 'Adidas', 'Puma', 'Vans', 'Converse',
            'Louis Vuitton', 'Gucci', 'Prada', 'Chanel', 'Dior',
            'Havaianas', 'Melissa', 'Schutz', 'Arezzo', 'Anacapri',
            'Levi\'s', 'Calvin Klein', 'Tommy Hilfiger', 'Lacoste', 'Polo Ralph Lauren',
        ];

        foreach ($brands as $name) {
            Brand::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }
    }
}
