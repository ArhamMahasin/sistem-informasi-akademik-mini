<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Angkatan;
use App\Models\Mahasiswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Anggota 4 — Kenaikan semester mahasiswa secara massal.
 * Hanya mahasiswa berstatus Aktif yang dinaikkan semesternya.
 */
class KenaikanSemesterController extends Controller
{
    /** Batas semester maksimal (7 tahun masa studi). */
    public const SEMESTER_MAKSIMAL = 14;

    public function index(Request $request): View
    {
        $angkatanId = $request->query('angkatan_id');

        $rekap = Mahasiswa::query()
            ->where('status', 'Aktif')
            ->when($angkatanId, fn ($q) => $q->where('angkatan_id', $angkatanId))
            ->select('semester_berjalan', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('semester_berjalan')
            ->orderBy('semester_berjalan')
            ->get();

        return view('admin.pengaturan-akademik.kenaikan-semester.index', [
            'rekap' => $rekap,
            'totalAktif' => $rekap->sum('jumlah'),
            'angkatan' => Angkatan::orderByDesc('tahun')->get(),
            'angkatanId' => $angkatanId,
            'semesterMaksimal' => self::SEMESTER_MAKSIMAL,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'angkatan_id' => ['nullable', 'exists:angkatan,id'],
            'konfirmasi' => ['accepted'],
        ], [
            'angkatan_id.exists' => 'Angkatan yang dipilih tidak ditemukan.',
            'konfirmasi.accepted' => 'Centang konfirmasi terlebih dahulu sebelum menaikkan semester.',
        ]);

        $query = Mahasiswa::query()
            ->where('status', 'Aktif')
            ->when($data['angkatan_id'] ?? null, fn ($q, $id) => $q->where('angkatan_id', $id));

        [$naik, $dilewati] = DB::transaction(function () use ($query) {
            $dilewati = (clone $query)
                ->where('semester_berjalan', '>=', self::SEMESTER_MAKSIMAL)
                ->count();

            $naik = (clone $query)
                ->where('semester_berjalan', '<', self::SEMESTER_MAKSIMAL)
                ->increment('semester_berjalan');

            return [$naik, $dilewati];
        });

        if ($naik === 0) {
            return back()->with('warning', 'Tidak ada mahasiswa aktif yang semesternya dapat dinaikkan.');
        }

        $pesan = "Semester {$naik} mahasiswa aktif berhasil dinaikkan satu tingkat.";

        if ($dilewati > 0) {
            $pesan .= " {$dilewati} mahasiswa dilewati karena sudah mencapai semester ".self::SEMESTER_MAKSIMAL.'.';
        }

        return redirect()
            ->route('admin.pengaturan.kenaikan-semester.index', array_filter(['angkatan_id' => $data['angkatan_id'] ?? null]))
            ->with('success', $pesan);
    }
}
