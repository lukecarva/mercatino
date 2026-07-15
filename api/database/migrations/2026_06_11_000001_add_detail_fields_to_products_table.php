<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('material', 100)->nullable()->after('color');
            $table->json('measurements')->nullable()->after('material');
            $table->boolean('accepts_offer')->default(false)->after('compare_at_price_cents');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['material', 'measurements', 'accepts_offer']);
        });
    }
};
