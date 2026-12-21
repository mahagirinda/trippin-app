<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [IMPROVISASI - Task 4]
 * Menambahkan kolom deleted_at (SoftDeletes) pada tabel destinations.
 * Kompatibel di SQLite maupun MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->softDeletes()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};