<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeAkademikRequest;
use App\Models\TahunAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Anggota 4 — Pengaturan periode KRS dan periode perubahan nilai.
 * Periode selalu berlaku untuk semester yang sedang aktif.
 */
class PeriodeAkademikController extends Controller
{
    public function index(): View
    {
        return view('admin.pengaturan-akademik.periode.index', [
            'aktif' => TahunAkademik::semesterAktif(),
        ]);
    }

    public function update(PeriodeAkademikRequest $request): RedirectResponse
    {
        $aktif = TahunAkademik::semesterAktif();

        if (! $aktif) {
            return redirect()
                ->route('admin.pengaturan.periode.index')
                ->with('warning', 'Belum ada semester aktif. Tentukan semester aktif terlebih dahulu.');
        }

        $jenis = $request->validated('jenis'); // krs atau nilai
        $dibuka = $request->boolean('dibuka');

        $aktif->update([
            "{$jenis}_dibuka" => $dibuka,
            "tanggal_mulai_{$jenis}" => $request->validated('tanggal_mulai'),
            "tanggal_selesai_{$jenis}" => $request->validated('tanggal_selesai'),
        ]);

        [$tipe, $pesan] = $this->pesanHasil($aktif->refresh(), $jenis, $dibuka);

        return redirect()
            ->route('admin.pengaturan.periode.index')
            ->with($tipe, $pesan);
    }

    /**
     * Pesan sesuai keadaan sebenarnya: ditutup, benar-benar terbuka sekarang,
     * baru akan dibuka nanti, atau jadwalnya sudah lewat.
     */
    private function pesanHasil(TahunAkademik $aktif, string $jenis, bool $dibuka): array
    {
        $nama = $jenis === 'krs' ? 'periode pengisian KRS' : 'periode perubahan nilai';

        if (! $dibuka) {
            return ['success', ucfirst("{$nama} {$aktif->label} berhasil ditutup.")];
        }

        $sedangDibuka = $jenis === 'krs' ? $aktif->krsSedangDibuka() : $aktif->nilaiSedangDibuka();

        if ($sedangDibuka) {
            return ['success', ucfirst("{$nama} {$aktif->label} berhasil dibuka.")];
        }

        $mulai = $aktif->{"tanggal_mulai_{$jenis}"};
        $selesai = $aktif->{"tanggal_selesai_{$jenis}"};

        if ($mulai && now()->lt($mulai)) {
            return ['info', "Jadwal {$nama} disimpan. Periode akan dibuka pada {$mulai->format('d/m/Y H:i')}."];
        }

        return ['warning', "Jadwal {$nama} disimpan, tetapi rentang waktunya sudah lewat ({$mulai?->format('d/m/Y H:i')} – {$selesai?->format('d/m/Y H:i')}) sehingga periode tidak terbuka. Ubah tanggalnya agar mencakup waktu sekarang."];
    }
}