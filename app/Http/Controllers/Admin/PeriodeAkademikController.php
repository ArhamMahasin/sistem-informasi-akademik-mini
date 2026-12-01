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

        $nama = $jenis === 'krs' ? 'Periode pengisian KRS' : 'Periode perubahan nilai';
        $status = $dibuka ? 'dibuka' : 'ditutup';

        return redirect()
            ->route('admin.pengaturan.periode.index')
            ->with('success', "{$nama} {$aktif->label} berhasil {$status}.");
    }
}
