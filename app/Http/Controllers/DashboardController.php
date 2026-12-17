<?php

namespace App\Http\Controllers;

use App\Models\DetailKrs;
use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /**
     * Nama hari ini dalam bahasa Indonesia (zona waktu WIB).
     */
    private function hariIni(): string
    {
        return self::HARI[now()->timezone('Asia/Jakarta')->dayOfWeekIso - 1];
    }

    /**
     * Dashboard Admin.
     */
    public function admin(): View
    {
        $tahunAktif = TahunAkademik::semesterAktif();

        $statistik = [
            'akun' => User::count(),
            'mahasiswa_aktif' => Mahasiswa::where('status', 'Aktif')->count(),
            'mahasiswa_total' => Mahasiswa::count(),
            'dosen' => Dosen::count(),
            'prodi' => ProgramStudi::count(),
            'mata_kuliah' => MataKuliah::count(),
        ];

        $semester = [
            'kelas' => 0,
            'jadwal' => 0,
            'krs_disimpan' => 0,
            'krs_draft' => 0,
        ];

        if ($tahunAktif) {
            $semester['kelas'] = KelasKuliah::where('tahun_akademik_id', $tahunAktif->id)->count();
            $semester['jadwal'] = JadwalKuliah::whereHas(
                'kelasKuliah',
                fn ($q) => $q->where('tahun_akademik_id', $tahunAktif->id)
            )->count();
            $semester['krs_disimpan'] = Krs::where('tahun_akademik_id', $tahunAktif->id)
                ->where('status', 'disimpan')->count();
            $semester['krs_draft'] = Krs::where('tahun_akademik_id', $tahunAktif->id)
                ->where('status', 'draft')->count();
        }

        return view('admin.dashboard', compact('tahunAktif', 'statistik', 'semester'));
    }

    /**
     * Dashboard Dosen.
     */
    public function dosen(): View
    {
        $dosen = Auth::user()->dosen;

        if (!$dosen) {
            abort(404, 'Data dosen tidak ditemukan.');
        }

        $tahunAktif = TahunAkademik::semesterAktif();

        $jumlahKelas = 0;
        $jumlahMahasiswa = 0;
        $nilaiBelumDiisi = 0;
        $jadwalHariIni = collect();

        if ($tahunAktif) {
            $kelasIds = KelasKuliah::query()
                ->where('tahun_akademik_id', $tahunAktif->id)
                ->whereHas('jadwalKuliah', fn ($q) => $q->where('dosen_id', $dosen->id))
                ->pluck('id');

            $jumlahKelas = $kelasIds->count();

            $detailKrs = DetailKrs::query()
                ->whereIn('kelas_kuliah_id', $kelasIds)
                ->whereHas('krs', fn ($q) => $q->where('status', 'disimpan'));

            $jumlahMahasiswa = (clone $detailKrs)
                ->join('krs', 'krs.id', '=', 'detail_krs.krs_id')
                ->distinct()
                ->count('krs.mahasiswa_id');

            $nilaiBelumDiisi = (clone $detailKrs)
                ->where(function ($q) {
                    $q->whereDoesntHave('nilai')
                        ->orWhereHas('nilai', fn ($n) => $n->whereNull('nilai_akhir'));
                })
                ->count();

            $jadwalHariIni = JadwalKuliah::query()
                ->where('dosen_id', $dosen->id)
                ->where('hari', $this->hariIni())
                ->whereIn('kelas_kuliah_id', $kelasIds)
                ->with('kelasKuliah.mataKuliah')
                ->orderBy('jam_mulai')
                ->get();
        }

        return view('dosen.dashboard', [
            'dosen' => $dosen,
            'tahunAktif' => $tahunAktif,
            'jumlahKelas' => $jumlahKelas,
            'jumlahMahasiswa' => $jumlahMahasiswa,
            'nilaiBelumDiisi' => $nilaiBelumDiisi,
            'jadwalHariIni' => $jadwalHariIni,
            'hariIni' => $this->hariIni(),
        ]);
    }

    /**
     * Dashboard Mahasiswa.
     */
    public function mahasiswa(): View
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        $mahasiswa->load(['programStudi', 'angkatan']);

        $tahunAktif = TahunAkademik::semesterAktif();

        // KRS pada semester aktif (jika ada).
        $krsAktif = $tahunAktif
            ? $mahasiswa->krs()
                ->where('tahun_akademik_id', $tahunAktif->id)
                ->with([
                    'detailKrs.kelasKuliah.mataKuliah',
                    'detailKrs.kelasKuliah.jadwalKuliah',
                ])
                ->first()
            : null;

        $jadwalHariIni = collect();

        if ($krsAktif && $krsAktif->status === 'disimpan') {
            $hari = $this->hariIni();

            $jadwalHariIni = $krsAktif->detailKrs
                ->flatMap(function ($detail) use ($hari) {
                    $kelas = $detail->kelasKuliah;

                    return $kelas->jadwalKuliah
                        ->where('hari', $hari)
                        ->map(fn ($jadwal) => (object) [
                            'mata_kuliah' => $kelas->mataKuliah?->nama_mk,
                            'kelas' => $kelas->nama_kelas,
                            'jam_mulai' => $jadwal->jam_mulai,
                            'jam_selesai' => $jadwal->jam_selesai,
                            'ruangan' => $jadwal->ruangan,
                        ]);
                })
                ->sortBy('jam_mulai')
                ->values();
        }

        // IPK dan SKS lulus: memakai nilai terbaru tiap mata kuliah (sama seperti halaman Informasi Akademik).
        $detailBernilai = DetailKrs::query()
            ->whereHas('krs', fn ($q) => $q->where('mahasiswa_id', $mahasiswa->id)->where('status', 'disimpan'))
            ->whereHas('nilai', fn ($q) => $q->whereNotNull('nilai_akhir'))
            ->with(['nilai', 'krs.tahunAkademik', 'kelasKuliah.mataKuliah'])
            ->get()
            ->filter(fn ($d) => $d->kelasKuliah?->mataKuliah)
            ->sortByDesc(fn ($d) => sprintf(
                '%s-%010d',
                $d->krs?->tahunAkademik?->tanggal_mulai?->format('Y-m-d') ?? '0000-00-00',
                $d->id
            ))
            ->unique(fn ($d) => $d->kelasKuliah->mataKuliah->id);
            ->filter(fn ($d) => $d->nilai->bobot !== null);

        $totalSks = $detailBernilai->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks);
        $totalMutu = $detailBernilai->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks * $d->nilai->bobot);

        $ipk = $totalSks > 0 ? round($totalMutu / $totalSks, 2) : 0.0;

        $sksLulus = $detailBernilai
            ->filter(fn ($d) => in_array($d->nilai->nilai_huruf, ['A', 'B', 'C', 'D'], true))
            ->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks);

        return view('mahasiswa.dashboard', [
            'mahasiswa' => $mahasiswa,
            'tahunAktif' => $tahunAktif,
            'krsAktif' => $krsAktif,
            'jadwalHariIni' => $jadwalHariIni,
            'hariIni' => $this->hariIni(),
            'ipk' => $ipk,
            'sksLulus' => $sksLulus,
        ]);
    }
}