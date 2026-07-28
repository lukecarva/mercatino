<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boost_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->string('period', 7);
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('used')->default(0);
            $table->timestamps();

            $table->unique(['seller_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boost_credits');
    }
};
