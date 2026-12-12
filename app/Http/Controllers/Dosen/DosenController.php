<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\JadwalKuliah;
use App\Models\Mahasiswa;
use App\Models\DetailKrs;
use App\Models\Nilai;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DosenController extends Controller
{
    private function dosen()
    {
        $dosen = auth()->user()->dosen;

        if (!$dosen) {
            abort(403, 'Data dosen tidak ditemukan.');
        }

        return $dosen;
    }

    private function pastikanDosenMengampu(KelasKuliah $kelas): void
    {
        $ada = $kelas->jadwalKuliah()
            ->where('dosen_id', $this->dosen()->id)
            ->exists();

        if (!$ada) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }
    }

    private function pastikanPeriodeNilaiTerbuka(KelasKuliah $kelas): void
    {
        $tahun = $kelas->tahunAkademik;

        if (!$tahun || !$tahun->nilai_dibuka) {
            abort(403, 'Periode input nilai belum dibuka.');
        }

        if ($tahun->tanggal_mulai_nilai && now()->lt($tahun->tanggal_mulai_nilai)) {
            abort(403, 'Periode input nilai belum dimulai.');
        }

        if ($tahun->tanggal_selesai_nilai && now()->gt($tahun->tanggal_selesai_nilai)) {
            abort(403, 'Periode input nilai sudah berakhir.');
        }
    }

    private function kelasDosen()
    {
        return KelasKuliah::query()
            ->whereHas('jadwalKuliah', function ($query) {
                $query->where('dosen_id', $this->dosen()->id);
            });
    }

    public function kelas(): View
    {
        $kelas = $this->kelasDosen()
            ->with(['mataKuliah', 'tahunAkademik', 'jadwalKuliah'])
            ->withCount('detailKrs')
            ->orderBy('id')
            ->paginate(10);

        return view('dosen.kelas.index', compact('kelas'));
    }

    public function jadwal(): View
    {
        $jadwal = JadwalKuliah::query()
            ->where('dosen_id', $this->dosen()->id)
            ->with(['kelasKuliah.mataKuliah', 'kelasKuliah.tahunAkademik'])
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->paginate(10);

        return view('dosen.jadwal.index', compact('jadwal'));
    }

    public function mahasiswa(KelasKuliah $kelas): View
    {
        $this->pastikanDosenMengampu($kelas);

        $kelas->load(['mataKuliah', 'tahunAkademik']);

        $mahasiswa = Mahasiswa::query()
            ->whereHas('krs', function ($query) use ($kelas) {
                $query->where('tahun_akademik_id', $kelas->tahun_akademik_id)
                    ->where('status', 'disimpan')
                    ->whereHas('detailKrs', function ($detail) use ($kelas) {
                        $detail->where('kelas_kuliah_id', $kelas->id);
                    });
            })
            ->with([
                'programStudi',
                'krs' => function ($query) use ($kelas) {
                    $query->where('tahun_akademik_id', $kelas->tahun_akademik_id)
                        ->where('status', 'disimpan')
                        ->with([
                            'detailKrs' => function ($detail) use ($kelas) {
                                $detail->where('kelas_kuliah_id', $kelas->id)
                                    ->with('nilai');
                            },
                        ]);
                },
            ])
            ->orderBy('nama')
            ->paginate(10);

        return view('dosen.mahasiswa.index', compact('kelas', 'mahasiswa'));
    }

    public function nilai(KelasKuliah $kelas): View
    {
        $this->pastikanDosenMengampu($kelas);

        $kelas->load(['mataKuliah', 'tahunAkademik']);

        $detailKrs = DetailKrs::query()
            ->where('kelas_kuliah_id', $kelas->id)
            ->whereHas('krs', fn ($query) => $query->where('status', 'disimpan'))
            ->with(['krs.mahasiswa', 'nilai'])
            ->get();

        return view('dosen.nilai.index', compact('kelas', 'detailKrs'));
    }

    public function simpanNilai(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanDosenMengampu($kelas);
        $this->pastikanPeriodeNilaiTerbuka($kelas);

        $validated = $request->validate([
            'nilai' => ['required', 'array'],
            'nilai.*.nilai_kehadiran' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai.*.nilai_tugas' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai.*.nilai_uts' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai.*.nilai_uas' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai.*.nilai_praktikum' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $detailIds = DetailKrs::query()
            ->where('kelas_kuliah_id', $kelas->id)
            ->whereHas('krs', fn ($query) => $query->where('status', 'disimpan'))
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        DB::transaction(function () use ($validated, $detailIds) {
            foreach ($validated['nilai'] as $detailId => $komponen) {
                if (!in_array((string) $detailId, $detailIds, true)) {
                    abort(403, 'Data mahasiswa tidak sesuai dengan kelas ini.');
                }

                $akhir =
                    ($komponen['nilai_kehadiran'] * 0.10) +
                    ($komponen['nilai_tugas'] * 0.20) +
                    ($komponen['nilai_uts'] * 0.25) +
                    ($komponen['nilai_uas'] * 0.30) +
                    ($komponen['nilai_praktikum'] * 0.15);

                Nilai::updateOrCreate(
                    ['detail_krs_id' => $detailId],
                    [
                        'nilai_kehadiran' => $komponen['nilai_kehadiran'],
                        'nilai_tugas' => $komponen['nilai_tugas'],
                        'nilai_uts' => $komponen['nilai_uts'],
                        'nilai_uas' => $komponen['nilai_uas'],
                        'nilai_praktikum' => $komponen['nilai_praktikum'],
                        'nilai_akhir' => round($akhir, 2),
                    ]
                );
            }
        });

        return redirect()
            ->route('dosen.kelas.nilai', $kelas->id)
            ->with('success', 'Nilai mahasiswa berhasil disimpan.');
    }

    public function rekap(): View
    {
        $kelas = $this->kelasDosen()
            ->with(['mataKuliah', 'tahunAkademik'])
            ->withCount([
                'detailKrs as jumlah_mahasiswa' => function ($query) {
                    $query->whereHas('krs', fn ($krs) => $krs->where('status', 'disimpan'));
                },
            ])
            ->orderBy('id')
            ->get();

        return view('dosen.rekap.index', compact('kelas'));
    }

    public function rekapKelas(KelasKuliah $kelas): View
    {
        $this->pastikanDosenMengampu($kelas);

        $kelas->load(['mataKuliah', 'tahunAkademik']);

        $detailKrs = DetailKrs::query()
            ->where('kelas_kuliah_id', $kelas->id)
            ->whereHas('krs', fn ($query) => $query->where('status', 'disimpan'))
            ->with(['krs.mahasiswa', 'nilai'])
            ->get();

        return view('dosen.rekap.kelas', compact('kelas', 'detailKrs'));
    }

    public function riwayat(): View
    {
        $detailKrs = DetailKrs::query()
            ->whereHas('kelasKuliah.jadwalKuliah', function ($query) {
                $query->where('dosen_id', $this->dosen()->id);
            })
            ->whereHas('krs', fn ($query) => $query->where('status', 'disimpan'))
            ->whereHas('nilai')
            ->with([
                'krs.mahasiswa',
                'kelasKuliah.mataKuliah',
                'kelasKuliah.tahunAkademik',
                'nilai',
            ])
            ->latest('updated_at')
            ->paginate(15);

        return view('dosen.riwayat.index', compact('detailKrs'));
    }
}