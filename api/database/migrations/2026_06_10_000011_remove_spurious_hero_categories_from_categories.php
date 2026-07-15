<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Slugs indevidamente inseridos na tabela categories pela migration 009
    private array $slugs = [
        'bolsas', 'calcados', 'roupas', 'acessorios',
        'streetwear', 'joias', 'oculos', 'perfumes',
    ];

    public function up(): void
    {
        // Remove apenas registros sem pai e sem produtos (seguros de apagar)
        foreach ($this->slugs as $slug) {
            DB::table('categories')
                ->where('slug', $slug)
                ->whereNull('parent_id')
                ->whereNotExists(
                    fn ($q) => $q->from('products')->whereColumn('products.category_id', 'categories.id')
                )
                ->delete();
        }
    }

    public function down(): void
    {
        // Irreversível: não recria os registros errados
    }
};
