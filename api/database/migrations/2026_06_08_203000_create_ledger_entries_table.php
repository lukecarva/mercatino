<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('seller_profiles')->cascadeOnDelete();
            $table->enum('type', [
                'sale_credit',
                'platform_fee',
                'boost_debit',
                'withdrawal',
                'refund_debit',
                'subscription_debit',
                'adjustment',
            ]);
            $table->bigInteger('amount_cents'); // positivo = crédito, negativo = débito
            $table->bigInteger('balance_after_cents');
            $table->string('description');
            $table->nullableMorphs('reference'); // polimórfico: order, withdrawal, etc.
            $table->timestamps();

            $table->index(['seller_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
