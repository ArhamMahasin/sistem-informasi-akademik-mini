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

        // Isi awal untuk mahasiswa yang SUDAH ada: dianggap berstatus seperti sekarang
        // sejak 1 Agustus tahun angkatannya.
        $mahasiswa = DB::table('mahasiswa')
            ->leftJoin('angkatan', 'angkatan.id', '=', 'mahasiswa.angkatan_id')
            ->select('mahasiswa.id', 'mahasiswa.status', 'angkatan.tahun')
            ->get();

        foreach ($mahasiswa->chunk(500) as $kelompok) {
            DB::table('riwayat_status_mahasiswa')->insert(
                $kelompok->map(fn ($m) => [
                    'mahasiswa_id' => $m->id,
                    'status_lama' => null,
                    'status_baru' => $m->status ?? 'Aktif',
                    'tanggal_efektif' => ($m->tahun ?: now()->year) . '-08-01',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all()
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_mahasiswa');
    }
};