<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Angkatan;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Anggota 4 — Kenaikan semester mahasiswa secara massal.
 * - Mahasiswa berstatus Aktif dan Cuti dinaikkan (semester cuti tetap dihitung agar sinkron dengan angkatannya); Lulus dan Nonaktif tidak. Yang sudah semester 14 dilewati.
 * - Hanya boleh dijalankan SATU KALI untuk setiap tahun akademik. Jaminannya ada di
 *   database: tabel kenaikan_semester punya UNIQUE(tahun_akademik_id).
 * - Seluruh proses berjalan dalam satu transaksi (semua berhasil atau semua dibatalkan).
 */
class KenaikanSemesterController extends Controller
{
    /** Batas semester maksimal (7 tahun masa studi). */
    public const SEMESTER_MAKSIMAL = 14;

    public function index(Request $request): View
    {
        $aktif = TahunAkademik::semesterAktif();

        // Filter angkatan HANYA memengaruhi tabel sebaran di layar.
        // Proses kenaikan selalu berlaku untuk semua angkatan.
        $angkatanId = $request->integer('angkatan_id') ?: null;

        $rekap = Mahasiswa::query()
            ->whereIn('status', ['Aktif', 'Cuti'])
            ->when($angkatanId, fn ($q) => $q->where('angkatan_id', $angkatanId))
            ->select('semester_berjalan', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('semester_berjalan')
            ->orderBy('semester_berjalan')
            ->get();

        $riwayat = $aktif
            ? DB::table('kenaikan_semester')->where('tahun_akademik_id', $aktif->id)->first()
            : null;

        return view('admin.pengaturan-akademik.kenaikan-semester.index', [
            'aktif' => $aktif,
            'rekap' => $rekap,
            'angkatan' => Angkatan::orderByDesc('tahun')->get(),
            'angkatanId' => $angkatanId,
            'semesterMaksimal' => self::SEMESTER_MAKSIMAL,
            'jumlahLayak' => $this->mahasiswaLayak()->count(),
            'jumlahDilewati' => $this->mahasiswaDilewati()->count(),
            'riwayat' => $riwayat,
            'waktuJalan' => $riwayat ? Carbon::parse($riwayat->created_at) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'konfirmasi' => ['accepted'],
        ], [
            'konfirmasi.accepted' => 'Centang konfirmasi terlebih dahulu sebelum menaikkan semester.',
        ]);

        $aktif = TahunAkademik::semesterAktif();

        if (! $aktif) {
            return back()->with('warning', 'Belum ada semester aktif. Tentukan semester aktif terlebih dahulu.');
        }

        if ($aktif->krsSedangDibuka()) {
            return back()->with('warning', 'Tutup periode KRS terlebih dahulu sebelum menaikkan semester.');
        }

        $pesanSudahJalan = "Kenaikan semester untuk {$aktif->label} sudah pernah dijalankan dan tidak dapat diulang.";

        if (DB::table('kenaikan_semester')->where('tahun_akademik_id', $aktif->id)->exists()) {
            return back()->with('danger', $pesanSudahJalan);
        }

        if (! $this->mahasiswaLayak()->exists()) {
            return back()->with('warning', 'Tidak ada mahasiswa (Aktif atau Cuti) yang semesternya dapat dinaikkan.');
        }

        try {
            [$naik, $dilewati] = DB::transaction(function () use ($aktif, $request) {
                $waktu = now();

                // 1. Catat dulu. Jika sudah ada (termasuk karena dua proses berjalan
                //    bersamaan), database menolak dan seluruh transaksi dibatalkan.
                $idCatatan = DB::table('kenaikan_semester')->insertGetId([
                    'tahun_akademik_id' => $aktif->id,
                    'dijalankan_oleh' => $request->user()->id,
                    'jumlah_naik' => 0,
                    'jumlah_dilewati' => 0,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ]);

                // 2. Naikkan semester mahasiswa Aktif dan Cuti yang belum mencapai batas
                $dilewati = $this->mahasiswaDilewati()->count();
                $naik = $this->mahasiswaLayak()->increment('semester_berjalan');

                // 3. Simpan hasil hitung pada catatan
                DB::table('kenaikan_semester')->where('id', $idCatatan)->update([
                    'jumlah_naik' => $naik,
                    'jumlah_dilewati' => $dilewati,
                    'updated_at' => now(),
                ]);

                return [$naik, $dilewati];
            });
        } catch (UniqueConstraintViolationException) {
            return back()->with('danger', $pesanSudahJalan);
        }

        $pesan = "{$naik} mahasiswa (Aktif dan Cuti) berhasil dinaikkan satu semester untuk {$aktif->label}.";

        if ($dilewati > 0) {
            $pesan .= " {$dilewati} mahasiswa dilewati karena sudah mencapai semester " . self::SEMESTER_MAKSIMAL . '.';
        }

        return redirect()
            ->route('admin.pengaturan.kenaikan-semester.index')
            ->with('success', $pesan);
    }

    /** Mahasiswa Aktif dan Cuti yang masih boleh dinaikkan (belum semester maksimal). */
    private function mahasiswaLayak(): Builder
    {
        return Mahasiswa::query()
            ->whereIn('status', ['Aktif', 'Cuti'])
            ->where('semester_berjalan', '<', self::SEMESTER_MAKSIMAL);
    }

    /** Mahasiswa Aktif dan Cuti yang sudah semester maksimal (dilewati). */
    private function mahasiswaDilewati(): Builder
    {
        return Mahasiswa::query()
            ->whereIn('status', ['Aktif', 'Cuti'])
            ->where('semester_berjalan', '>=', self::SEMESTER_MAKSIMAL);
    }
}