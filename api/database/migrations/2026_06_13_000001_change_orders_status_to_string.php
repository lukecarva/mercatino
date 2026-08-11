<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Converte orders.status de enum para string.
     *
     * O enum original só cobria estados de pagamento; a 2026_06_10_000003 expandiu
     * o enum via ALTER TABLE apenas no MySQL, deixando o SQLite (testes) com o enum
     * antigo e sem os estados de fulfilment (preparing/shipped/.../completed).
     * Usar string remove a divergência e aceita 'completed' em ambos os drivers.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 20)->default('pending_payment')->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE orders MODIFY COLUMN status
            ENUM('pending_payment','awaiting_payment','paid','preparing',
                 'shipped','delivered','completed','cancelled','canceled',
                 'disputed','refunded')
            NOT NULL DEFAULT 'pending_payment'"
        );
    }
};
