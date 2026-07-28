<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->bigInteger('price_month_cents')->unsigned()->default(0);
            $table->bigInteger('price_year_cents')->unsigned()->default(0);
            $table->decimal('commission_rate', 5, 2)->default(18.00);
            $table->unsignedInteger('max_active_listings')->nullable();
            $table->unsignedInteger('included_boosts_per_cycle')->default(0);
            $table->unsignedInteger('authentication_quota')->default(0);
            $table->bigInteger('withdrawal_min_cents')->unsigned()->default(5000);
            $table->string('withdrawal_frequency')->default('weekly');
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
