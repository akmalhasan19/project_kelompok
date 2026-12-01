<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Claim yang dilepas dihapus agar unique index tetap portabel di SQLite
     * dan MySQL/MariaDB (yang tidak mendukung partial unique index).
     */
    public function up(): void
    {
        Schema::create('slot_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('canteen_table_id')->constrained('canteen_tables')->restrictOnDelete();
            $table->foreignId('time_slot_id')->constrained('time_slots')->restrictOnDelete();
            $table->date('service_date');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['canteen_table_id', 'time_slot_id', 'service_date'], 'slot_claims_table_slot_date_unique');
            $table->index(['service_date', 'released_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('slot_claims');
    }
};
