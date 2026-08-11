<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('gateway')->default('mercadopago');
            $table->string('provider_payment_id')->nullable()->index();
            $table->enum('method', ['pix', 'credit_card', 'boleto']);
            $table->enum('status', ['pending', 'processing', 'paid', 'failed', 'refunded'])->default('pending');
            $table->unsignedBigInteger('amount_cents');
            $table->text('pix_qr_code')->nullable();
            $table->text('pix_qr_base64')->nullable();
            $table->timestamp('pix_expiration')->nullable();
            $table->string('boleto_url')->nullable();
            $table->json('provider_data')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
