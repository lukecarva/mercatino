<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return; // SQLite não suporta MODIFY COLUMN; aceita qualquer string nativamente
        }
        DB::statement("ALTER TABLE products MODIFY COLUMN status ENUM('draft','pending_review','active','paused','sold','rejected') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE products MODIFY COLUMN status ENUM('draft','active','paused','sold','rejected') NOT NULL DEFAULT 'draft'");
    }
};
