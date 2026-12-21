<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('favorites', function (Blueprint $table) {
            $table->foreignId('favorite_folder_id')
                ->nullable()
                ->after('destination_id')
                ->constrained('favorite_folders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('favorites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('favorite_folder_id');
        });
    }
};
