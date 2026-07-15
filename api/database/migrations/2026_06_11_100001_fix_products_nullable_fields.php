<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Allow drafts without condition or price
            $table->enum('condition', ['new_tag', 'new', 'like_new', 'very_good', 'good', 'fair'])
                  ->nullable()
                  ->change();
            $table->unsignedBigInteger('price_cents')->nullable()->change();

            // Allow drafts without title and description
            $table->string('title')->nullable()->change();
            $table->text('description')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->enum('condition', ['new', 'like_new', 'good', 'fair'])
                  ->nullable(false)
                  ->change();
            $table->unsignedBigInteger('price_cents')->nullable(false)->change();
            $table->string('title')->nullable(false)->change();
            $table->text('description')->nullable(false)->change();
        });
    }
};
