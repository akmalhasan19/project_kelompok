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
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('canteen_table_id')->nullable()->constrained('canteen_tables')->restrictOnDelete();
            $table->foreignId('time_slot_id')->nullable()->constrained('time_slots')->restrictOnDelete();
            $table->date('service_date')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 30);
            $table->unsignedSmallInteger('participant_count')->default(1);
            $table->string('purpose', 255)->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->unsignedSmallInteger('buffer_before_minutes')->default(0);
            $table->unsignedSmallInteger('buffer_after_minutes')->default(0);
            $table->string('cancellation_reason', 255)->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['facility_id', 'status', 'starts_at', 'ends_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('status');
            $table->index(['status', 'expires_at']);
            $table->index(['canteen_table_id', 'service_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
