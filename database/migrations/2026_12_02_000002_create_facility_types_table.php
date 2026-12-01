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
        Schema::create('facility_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('slug', 50)->unique();
            $table->enum('booking_strategy', ['interval', 'table_slot'])->default('interval');
            $table->unsignedSmallInteger('default_buffer_minutes')->default(0);
            $table->unsignedSmallInteger('default_min_duration_minutes')->default(30);
            $table->unsignedSmallInteger('default_max_duration_minutes')->default(240);
            $table->unsignedSmallInteger('default_min_notice_hours')->default(2);
            $table->unsignedSmallInteger('default_max_advance_days')->default(14);
            $table->unsignedSmallInteger('default_weekly_quota')->default(3);
            $table->boolean('requires_approval')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('booking_strategy');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facility_types');
    }
};
