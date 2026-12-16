<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\RiwayatStatusMahasiswa;
use App\Models\TahunAkademik;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Anggota 4 — Laporan akademik per tahun akademik (hanya membaca data).
 *
 * "Mahasiswa aktif" dihitung dari RIWAYAT status pada tanggal acuan, bukan dari
 * status terkini. Tanggal acuan = tanggal selesai tahun akademik, dibatasi paling
 * jauh hari ini (untuk semester yang sedang berjalan atau belum selesai).
 */
class LaporanAkademikController extends Controller
{
    private const VIEW = 'admin.pengaturan-akademik.laporan.index';

    public function index(Request $request): View|Response
    {
        $daftarTahun = TahunAkademik::orderByDesc('tahun_akademik')->orderByDesc('semester')->get();
        $daftarProdi = ProgramStudi::orderBy('nama_prodi')->get();

        // Validasi parameter URL: jika tidak valid, JANGAN tampilkan laporan apa pun.
        $validator = Validator::make($request->query(), [
            'tahun_akademik_id' => ['bail', 'nullable', 'integer', 'exists:tahun_akademik,id'],
            'program_studi_id' => ['bail', 'nullable', 'integer', 'exists:program_studi,id'],
        ], [
            'tahun_akademik_id.integer' => 'Tahun akademik tidak valid.',
            'tahun_akademik_id.exists' => 'Tahun akademik yang dipilih tidak ditemukan.',
            'program_studi_id.integer' => 'Program studi tidak valid.',
            'program_studi_id.exists' => 'Program studi yang dipilih tidak ditemukan.',
        ]);

        if ($validator->fails()) {
            return response()->view(self::VIEW, [
                'daftarTahun' => $daftarTahun,
                'daftarProdi' => $daftarProdi,
                'terpilih' => null,
                'prodiId' => null,
                'galat' => $validator->errors()->all(),
            ], 422);
        }

        // Default: semester aktif; jika belum ada, pakai yang terbaru.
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
            return view(self::VIEW, $data);
        }

        $taId = $terpilih->id;

        // Tanggal acuan riwayat status (dibatasi hari ini)
        $acuan = $terpilih->tanggal_selesai->isFuture() ? now() : $terpilih->tanggal_selesai->copy();

        // ID mahasiswa yang berstatus Aktif pada tanggal acuan (berdasarkan riwayat)
        $aktifIds = RiwayatStatusMahasiswa::mahasiswaAktifPada($acuan);

        $mahasiswaAktif = Mahasiswa::query()
            ->whereIn('id', $aktifIds)
            ->when($prodiId, fn ($q) => $q->where('program_studi_id', $prodiId))
            ->count();

        // Hanya mahasiswa yang aktif pada tanggal acuan DAN punya KRS di tahun akademik ini,
        // sehingga persentase tidak pernah melebihi 100% dan pembandingnya sama.
        $sudahKrs = Mahasiswa::query()
            ->whereIn('id', $aktifIds)
            ->when($prodiId, fn ($q) => $q->where('program_studi_id', $prodiId))
            ->whereHas('krs', fn ($k) => $k->where('tahun_akademik_id', $taId)->where('status', 'disimpan'))
            ->count();

        $persenKrs = $mahasiswaAktif > 0 ? (int) round($sudahKrs / $mahasiswaAktif * 100) : 0;

        $jumlahKelas = KelasKuliah::where('tahun_akademik_id', $taId)
            ->when($prodiId, fn ($q) => $q->whereHas('mataKuliah', fn ($m) => $m->where('program_studi_id', $prodiId)))
            ->count();

        // Nilai pada tahun akademik terpilih (nilai -> detail_krs -> krs -> mahasiswa)
        $nilaiQuery = DB::table('nilai')
            ->join('detail_krs', 'detail_krs.id', '=', 'nilai.detail_krs_id')
            ->join('krs', 'krs.id', '=', 'detail_krs.krs_id')
            ->join('mahasiswa', 'mahasiswa.id', '=', 'krs.mahasiswa_id')
            ->where('krs.tahun_akademik_id', $taId)
            ->when($prodiId, fn ($q) => $q->where('mahasiswa.program_studi_id', $prodiId))
            ->whereNotNull('nilai.nilai_huruf');

        $rataRataNilai = (clone $nilaiQuery)->avg('nilai.nilai_akhir');

        $sebaran = (clone $nilaiQuery)
            ->select('nilai.nilai_huruf', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('nilai.nilai_huruf')
            ->pluck('jumlah', 'nilai_huruf');

        // Pastikan A–E selalu tampil walaupun jumlahnya 0.
        $sebaranNilai = collect(['A', 'B', 'C', 'D', 'E'])
            ->mapWithKeys(fn ($huruf) => [$huruf => (int) ($sebaran[$huruf] ?? 0)]);

        $perProdi = ProgramStudi::query()
            ->when($prodiId, fn ($q) => $q->where('id', $prodiId))
            ->withCount([
                'mahasiswa as mahasiswa_aktif' => fn ($q) => $q->whereIn('mahasiswa.id', $aktifIds),
                'mahasiswa as sudah_krs' => fn ($q) => $q->whereIn('mahasiswa.id', $aktifIds)
                    ->whereHas('krs', fn ($k) => $k->where('tahun_akademik_id', $taId)->where('status', 'disimpan')),
            ])
            ->orderBy('nama_prodi')
            ->get();

        return view(self::VIEW, $data + [
            'acuan' => $acuan,
            'mahasiswaAktif' => $mahasiswaAktif,
            'sudahKrs' => $sudahKrs,
            'persenKrs' => $persenKrs,
            'jumlahKelas' => $jumlahKelas,
            'rataRataNilai' => $rataRataNilai,
            'sebaranNilai' => $sebaranNilai,
            'totalNilai' => $sebaranNilai->sum(),
            'perProdi' => $perProdi,
        ]);
    }
}