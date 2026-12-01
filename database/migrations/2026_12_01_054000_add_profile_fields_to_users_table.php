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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('nim_nip', 30)->nullable()->after('phone');
            $table->string('avatar_path')->nullable()->after('nim_nip');

            $table->index('nim_nip');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['nim_nip']);
            $table->dropColumn(['phone', 'nim_nip', 'avatar_path']);
        });
    }
};
