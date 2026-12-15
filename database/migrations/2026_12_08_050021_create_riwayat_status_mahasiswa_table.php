<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('status_lama', 20)->nullable();
            $table->string('status_baru', 20);
            $table->date('tanggal_efektif');
            $table->timestamps(); // created_at = waktu pencatatan
            $table->index(['mahasiswa_id', 'tanggal_efektif']);
        });

        // Isi awal untuk mahasiswa yang SUDAH ada sebelum fitur riwayat diterapkan.
        // Status awalnya dicatat berlaku sejak tanggal penerapan fitur ini (tanggal
        // migration dijalankan), karena status mereka sebelum tanggal itu tidak diketahui.
        $tanggalPenerapan = now()->toDateString();
        $waktuCatat = now();

        DB::table('mahasiswa')
            ->select('id', 'status')
            ->orderBy('id')
            ->chunk(500, function ($kelompok) use ($tanggalPenerapan, $waktuCatat) {
                DB::table('riwayat_status_mahasiswa')->insert(
                    $kelompok->map(fn ($m) => [
                        'mahasiswa_id' => $m->id,
                        'status_lama' => null,
                        'status_baru' => $m->status ?? 'Aktif',
                        'tanggal_efektif' => $tanggalPenerapan,
                        'created_at' => $waktuCatat,
                        'updated_at' => $waktuCatat,
                    ])->all()
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_mahasiswa');
    }
};