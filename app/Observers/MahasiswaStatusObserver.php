<?php

namespace App\Observers;

use App\Models\Mahasiswa;
use App\Models\RiwayatStatusMahasiswa;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat riwayat status mahasiswa setiap kali status dibuat atau berubah.
 */
class MahasiswaStatusObserver
{
    // Mahasiswa baru: catat status awalnya (dianggap berlaku sejak 1 Agustus tahun angkatan).
    public function created(Mahasiswa $mahasiswa): void
    {
        $tahun = DB::table('angkatan')->where('id', $mahasiswa->angkatan_id)->value('tahun');

        RiwayatStatusMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'status_lama' => null,
            'status_baru' => $mahasiswa->status,
            'tanggal_efektif' => ($tahun ?: now()->year) . '-08-01',
        ]);
    }

    // Status berubah: catat status lama, status baru, dan tanggal efektif (hari ini).
    public function updated(Mahasiswa $mahasiswa): void
    {
        if (! $mahasiswa->wasChanged('status')) {
            return;
        }

        RiwayatStatusMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'status_lama' => $mahasiswa->getRawOriginal('status'),
            'status_baru' => $mahasiswa->status,
            'tanggal_efektif' => now()->toDateString(),
        ]);
    }
}