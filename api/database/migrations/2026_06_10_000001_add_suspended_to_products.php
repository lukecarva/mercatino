<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Adiciona coluna suspension_reason
        Schema::table('products', function (Blueprint $table) {
            $table->string('suspension_reason')->nullable()->after('rejection_reason');
        });

        // 2. Adiciona 'suspended' ao enum (MySQL/MariaDB only)
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE products MODIFY COLUMN status ENUM('draft','pending_review','active','paused','sold','rejected','suspended') NOT NULL DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE products MODIFY COLUMN status ENUM('draft','pending_review','active','paused','sold','rejected') NOT NULL DEFAULT 'draft'");
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('suspension_reason');
        });
    }
};
