<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Anggota 4 — Laporan akademik per tahun akademik.
 * Hanya membaca data (tidak mengubah apa pun).
 */
class LaporanAkademikController extends Controller
{
    public function index(Request $request): View
    {
        $daftarTahun = TahunAkademik::orderByDesc('tahun_akademik')->orderByDesc('semester')->get();
        $daftarProdi = ProgramStudi::orderBy('nama_prodi')->get();

        // Default: semester aktif, jika belum ada pakai yang terbaru.
        $terpilih = $request->filled('tahun_akademik_id')
            ? $daftarTahun->firstWhere('id', (int) $request->query('tahun_akademik_id'))
            : ($daftarTahun->firstWhere('status_aktif', true) ?? $daftarTahun->first());

        $prodiId = $request->filled('program_studi_id') ? (int) $request->query('program_studi_id') : null;

        $data = [
            'daftarTahun' => $daftarTahun,
            'daftarProdi' => $daftarProdi,
            'terpilih' => $terpilih,
            'prodiId' => $prodiId,
        ];

        if (! $terpilih) {
            return view('admin.pengaturan-akademik.laporan.index', $data);
        }

        $taId = $terpilih->id;

        $mahasiswaAktif = Mahasiswa::where('status', 'Aktif')
            ->when($prodiId, fn ($q) => $q->where('program_studi_id', $prodiId))
            ->count();

        $krsDisimpan = Krs::where('tahun_akademik_id', $taId)
            ->where('status', 'disimpan')
            ->when($prodiId, fn ($q) => $q->whereHas('mahasiswa', fn ($m) => $m->where('program_studi_id', $prodiId)))
            ->count();

        $kelasDibuka = KelasKuliah::where('tahun_akademik_id', $taId)
            ->when($prodiId, fn ($q) => $q->whereHas('mataKuliah', fn ($m) => $m->where('program_studi_id', $prodiId)))
            ->count();

        // Nilai pada tahun akademik terpilih (nilai -> detail_krs -> krs -> mahasiswa).
        $nilaiQuery = DB::table('nilai')
            ->join('detail_krs', 'detail_krs.id', '=', 'nilai.detail_krs_id')
            ->join('krs', 'krs.id', '=', 'detail_krs.krs_id')
            ->join('mahasiswa', 'mahasiswa.id', '=', 'krs.mahasiswa_id')
            ->where('krs.tahun_akademik_id', $taId)
            ->when($prodiId, fn ($q) => $q->where('mahasiswa.program_studi_id', $prodiId))
            ->whereNotNull('nilai.nilai_huruf');

        $rataRataNilai = (clone $nilaiQuery)->avg('nilai.nilai_akhir');

        $sebaranNilai = (clone $nilaiQuery)
            ->select('nilai.nilai_huruf', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('nilai.nilai_huruf')
            ->pluck('jumlah', 'nilai_huruf');

        // Pastikan A–E selalu tampil walaupun jumlahnya 0.
        $sebaranNilai = collect(['A', 'B', 'C', 'D', 'E'])
            ->mapWithKeys(fn ($huruf) => [$huruf => (int) ($sebaranNilai[$huruf] ?? 0)]);

        $perProdi = ProgramStudi::query()
            ->when($prodiId, fn ($q) => $q->where('id', $prodiId))
            ->withCount([
                'mahasiswa as mahasiswa_aktif' => fn ($q) => $q->where('status', 'Aktif'),
                'mahasiswa as sudah_krs' => fn ($q) => $q->where('status', 'Aktif')
                    ->whereHas('krs', fn ($k) => $k->where('tahun_akademik_id', $taId)->where('status', 'disimpan')),
            ])
            ->orderBy('nama_prodi')
            ->get();

        return view('admin.pengaturan-akademik.laporan.index', $data + [
            'mahasiswaAktif' => $mahasiswaAktif,
            'krsDisimpan' => $krsDisimpan,
            'kelasDibuka' => $kelasDibuka,
            'rataRataNilai' => $rataRataNilai,
            'sebaranNilai' => $sebaranNilai,
            'totalNilai' => $sebaranNilai->sum(),
            'perProdi' => $perProdi,
        ]);
    }
}
