<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_nilai', function (Blueprint $table) {
            $table->id();

            // Referensi nilai. Riwayat tetap ada jika nilai induk dihapus.
            $table->foreignId('nilai_id')
                ->nullable()
                ->constrained('nilai')
                ->nullOnDelete();

            // Dosen yang melakukan perubahan.
            $table->foreignId('dosen_id')
                ->constrained('dosen')
                ->restrictOnDelete();

            // Perubahan komponen nilai.
            $table->decimal('nilai_kehadiran_lama', 5, 2)->nullable();
            $table->decimal('nilai_kehadiran_baru', 5, 2)->nullable();

            $table->decimal('nilai_tugas_lama', 5, 2)->nullable();
            $table->decimal('nilai_tugas_baru', 5, 2)->nullable();

            $table->decimal('nilai_uts_lama', 5, 2)->nullable();
            $table->decimal('nilai_uts_baru', 5, 2)->nullable();

            $table->decimal('nilai_uas_lama', 5, 2)->nullable();
            $table->decimal('nilai_uas_baru', 5, 2)->nullable();

            $table->decimal('nilai_praktikum_lama', 5, 2)->nullable();
            $table->decimal('nilai_praktikum_baru', 5, 2)->nullable();

            // Perubahan hasil akhir.
            $table->decimal('nilai_akhir_lama', 5, 2)->nullable();
            $table->decimal('nilai_akhir_baru', 5, 2)->nullable();

            $table->enum('nilai_huruf_lama', ['A', 'B', 'C', 'D', 'E'])->nullable();
            $table->enum('nilai_huruf_baru', ['A', 'B', 'C', 'D', 'E'])->nullable();

            $table->decimal('bobot_lama', 3, 2)->nullable();
            $table->decimal('bobot_baru', 3, 2)->nullable();

            $table->timestamps();

            $table->index(['nilai_id', 'created_at']);
            $table->index(['dosen_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_nilai');
    }
};
