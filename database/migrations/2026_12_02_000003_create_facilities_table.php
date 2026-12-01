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
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('facility_type_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('capacity');

            // Null berarti mengikuti default FacilityType.
            $table->unsignedSmallInteger('buffer_minutes')->nullable();
            $table->unsignedSmallInteger('min_duration_minutes')->nullable();
            $table->unsignedSmallInteger('max_duration_minutes')->nullable();
            $table->unsignedSmallInteger('min_notice_hours')->nullable();
            $table->unsignedSmallInteger('max_advance_days')->nullable();
            $table->unsignedSmallInteger('weekly_quota')->nullable();
            $table->boolean('requires_approval')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['building_id', 'code']);
            $table->index('capacity');
            $table->index(['is_active', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
