<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->string('check_in_token', 64)->nullable()->unique()->after('checked_in_at');
            $table->string('check_in_pin', 8)->nullable()->after('check_in_token');
            $table->foreignId('checked_in_by')->nullable()->after('check_in_pin')->constrained('users')->nullOnDelete();
            $table->string('check_in_method', 32)->nullable()->after('checked_in_by');

            $table->index(['service_date', 'check_in_pin']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropUnique(['check_in_token']);
            $table->dropIndex(['service_date', 'check_in_pin']);
            $table->dropForeign(['checked_in_by']);
            $table->dropColumn(['check_in_token', 'check_in_pin', 'checked_in_by', 'check_in_method']);
        });
    }
};
