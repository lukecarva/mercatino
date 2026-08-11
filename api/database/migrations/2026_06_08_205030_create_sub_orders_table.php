<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('seller_profiles')->cascadeOnDelete();
            $table->enum('status', [
                'pending_payment', 'paid', 'preparing',
                'shipped', 'delivered', 'completed', 'disputed', 'refunded',
            ])->default('pending_payment');
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('commission_cents');
            $table->unsignedBigInteger('seller_net_cents');
            $table->unsignedBigInteger('shipping_cents')->default(0);
            $table->string('tracking_code')->nullable();
            $table->string('tracking_url')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['order_id']);
            $table->index(['seller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_orders');
    }
};
