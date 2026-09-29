<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Converte sub_orders.status de enum para string, acompanhando a mesma
     * mudança feita em orders.status. Permite o estado 'cancelled' (usado ao
     * expirar pedidos não pagos) em MySQL e SQLite sem divergência de schema.
     */
    public function up(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->string('status', 20)->default('pending_payment')->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE sub_orders MODIFY COLUMN status
            ENUM('pending_payment','paid','preparing','shipped',
                 'delivered','completed','disputed','refunded')
            NOT NULL DEFAULT 'pending_payment'"
        );
    }
};
