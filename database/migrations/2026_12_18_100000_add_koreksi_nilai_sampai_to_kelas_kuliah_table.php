<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas_kuliah', function (Blueprint $table) {
            // Izin koreksi nilai dari admin untuk kelas semester lama.
            $table->dateTime('koreksi_nilai_sampai')->nullable()->after('kapasitas');
        });
    }

    public function down(): void
    {
        Schema::table('kelas_kuliah', function (Blueprint $table) {
            $table->dropColumn('koreksi_nilai_sampai');
        });
    }
};
