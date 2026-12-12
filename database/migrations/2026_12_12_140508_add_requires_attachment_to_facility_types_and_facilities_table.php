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
        Schema::table('facility_types', function (Blueprint $table): void {
            $table->boolean('requires_attachment')->default(false)->after('requires_approval');
        });

        Schema::table('facilities', function (Blueprint $table): void {
            // Null berarti mengikuti default FacilityType.
            $table->boolean('requires_attachment')->nullable()->after('requires_approval');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facility_types', function (Blueprint $table): void {
            $table->dropColumn('requires_attachment');
        });

        Schema::table('facilities', function (Blueprint $table): void {
            $table->dropColumn('requires_attachment');
        });
    }
};
