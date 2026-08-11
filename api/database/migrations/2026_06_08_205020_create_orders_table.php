<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('code', 20)->unique(); // MKT-XXXXXX
            $table->enum('status', ['pending_payment', 'paid', 'canceled', 'refunded'])->default('pending_payment');
            $table->enum('payment_method', ['pix', 'credit_card', 'boleto']);
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('shipping_cents')->default(0);
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->json('shipping_address'); // snapshot do endereço
            $table->timestamps();

            $table->index(['buyer_id', 'status']);
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
