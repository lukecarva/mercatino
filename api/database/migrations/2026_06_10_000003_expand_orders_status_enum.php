<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') return;

        // Expande o enum de orders.status para incluir todos os estados
        // de fulfilment (antes só tinha estados de pagamento).
        DB::statement("ALTER TABLE orders MODIFY COLUMN status
            ENUM('pending_payment','awaiting_payment','paid','preparing',
                 'shipped','delivered','completed','cancelled','canceled',
                 'disputed','refunded')
            NOT NULL DEFAULT 'pending_payment'"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') return;

        DB::statement("ALTER TABLE orders MODIFY COLUMN status
            ENUM('pending_payment','paid','canceled','refunded')
            NOT NULL DEFAULT 'pending_payment'"
        );
    }
};
