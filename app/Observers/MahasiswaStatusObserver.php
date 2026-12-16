<?php

namespace App\Observers;

use App\Models\Mahasiswa;
use App\Models\RiwayatStatusMahasiswa;

/**
 * Mencatat riwayat status mahasiswa setiap kali status dibuat atau berubah.
 */
class MahasiswaStatusObserver
{
    // Mahasiswa baru: status awal berlaku sejak data mahasiswa dibuat (created_at).
    public function created(Mahasiswa $mahasiswa): void
    {
        RiwayatStatusMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'status_lama' => null,
            'status_baru' => $mahasiswa->status,
            'tanggal_efektif' => ($mahasiswa->created_at ?? now())->toDateString(),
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