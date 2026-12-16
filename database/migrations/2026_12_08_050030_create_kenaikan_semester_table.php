<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kenaikan_semester', function (Blueprint $table) {
            $table->id();
            // unique = database menolak catatan kedua untuk tahun akademik yang sama
            $table->foreignId('tahun_akademik_id')->unique()->constrained('tahun_akademik')->cascadeOnDelete();
            $table->foreignId('dijalankan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('jumlah_naik')->default(0);
            $table->unsignedInteger('jumlah_dilewati')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kenaikan_semester');
    }
};