<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->timestamp('removed_at')->nullable()->after('seller_replied_at');
            $table->string('removal_reason')->nullable()->after('removed_at');
            $table->boolean('is_flagged')->default(false)->after('removal_reason');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['removed_at', 'removal_reason', 'is_flagged']);
        });
    }
};
