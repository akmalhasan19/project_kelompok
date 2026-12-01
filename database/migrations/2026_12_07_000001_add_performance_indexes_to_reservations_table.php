<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah index komposit untuk query operasional, dashboard, dan laporan (F11.T02.S04).
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->index(['status', 'starts_at'], 'idx_reservations_status_starts_at');
            $table->index(['status', 'ends_at'], 'idx_reservations_status_ends_at');
            $table->index(['service_date', 'status'], 'idx_reservations_service_date_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex('idx_reservations_status_starts_at');
            $table->dropIndex('idx_reservations_status_ends_at');
            $table->dropIndex('idx_reservations_service_date_status');
        });
    }
};
