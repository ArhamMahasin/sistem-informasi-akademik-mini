<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\JadwalKuliah;
use App\Models\Mahasiswa;
use App\Models\DetailKrs;
use App\Models\Nilai;
use App\Models\RiwayatNilai;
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
        // Satu aturan yang sama dengan pengaturan admin: semester harus aktif,
        // periode dibuka, kedua tanggal terisi, dan waktu sekarang ada di antaranya.
        $tahun = $kelas->tahunAkademik;

        if ($kelas->koreksiNilaiDibuka()) {
            return;
        }

        if (!$tahun || !$tahun->nilaiSedangDibuka()) {
            abort(403, 'Periode input nilai sedang ditutup.');
        }
    }

    private function konversiNilai(float $nilaiAkhir): array
    {
        if ($nilaiAkhir >= 80) {
            return ['nilai_huruf' => 'A', 'bobot' => 4];
        }

        if ($nilaiAkhir >= 70) {
            return ['nilai_huruf' => 'B', 'bobot' => 3];
        }

        if ($nilaiAkhir >= 60) {
            return ['nilai_huruf' => 'C', 'bobot' => 2];
        }

        if ($nilaiAkhir >= 50) {
            return ['nilai_huruf' => 'D', 'bobot' => 1];
        }

        return ['nilai_huruf' => 'E', 'bobot' => 0];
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
            ->where(function ($query) {
                $query->whereHas('tahunAkademik', fn ($t) => $t->where('status_aktif', true))
                    ->orWhere('koreksi_nilai_sampai', '>', now());
            })
            ->with(['mataKuliah', 'tahunAkademik', 'jadwalKuliah'])
            ->withCount([
                'detailKrs as jumlah_mahasiswa' => function ($query) {
                    $query->whereHas('krs', function ($krs) {
                        $krs->where('status', 'disimpan');
                    });
                },
            ])
            ->orderBy('id')
            ->paginate(10);

        return view('dosen.kelas.index', compact('kelas'));
    }

    public function jadwal(): View
    {
        $jadwal = JadwalKuliah::query()
            ->where('dosen_id', $this->dosen()->id)
            ->whereHas('kelasKuliah.tahunAkademik', function ($query) {
                $query->where('status_aktif', true);
            })
            ->with(['kelasKuliah.mataKuliah', 'kelasKuliah.tahunAkademik'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 99 END")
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

        // Mahasiswa yang kelima kolomnya kosong dilewati (diisi belakangan).
        $request->merge(['nilai' => collect((array) $request->input('nilai'))
            ->reject(fn ($baris) => collect((array) $baris)->every(fn ($v) => $v === null || $v === ''))
            ->all()]);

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

        $dosenId = $this->dosen()->id;

        DB::transaction(function () use ($validated, $detailIds, $dosenId) {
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

                $nilaiAkhir = round($akhir, 2);
                $konversi = $this->konversiNilai($nilaiAkhir);

                $nilaiBaru = [
                    'nilai_kehadiran' => $komponen['nilai_kehadiran'],
                    'nilai_tugas' => $komponen['nilai_tugas'],
                    'nilai_uts' => $komponen['nilai_uts'],
                    'nilai_uas' => $komponen['nilai_uas'],
                    'nilai_praktikum' => $komponen['nilai_praktikum'],
                    'nilai_akhir' => $nilaiAkhir,
                    'nilai_huruf' => $konversi['nilai_huruf'],
                    'bobot' => $konversi['bobot'],
                ];

                $nilai = Nilai::where('detail_krs_id', $detailId)
                    ->lockForUpdate()
                    ->first();

                // Input pertama tidak dicatat sebagai perubahan.
                if (!$nilai) {
                    Nilai::create(array_merge(
                        ['detail_krs_id' => $detailId],
                        $nilaiBaru
                    ));

                    continue;
                }

                $kolomNilai = [
                    'nilai_kehadiran',
                    'nilai_tugas',
                    'nilai_uts',
                    'nilai_uas',
                    'nilai_praktikum',
                    'nilai_akhir',
                    'nilai_huruf',
                    'bobot',
                ];

                $nilaiLama = [];

                foreach ($kolomNilai as $kolom) {
                    $nilaiLama[$kolom] = $nilai->getAttribute($kolom);
                }

                $adaPerubahan = false;

                foreach ($kolomNilai as $kolom) {
                    $lama = $nilaiLama[$kolom];
                    $baru = $nilaiBaru[$kolom];

                    if ($lama === null && $baru === null) {
                        continue;
                    }

                    if ($lama === null || $baru === null) {
                        $adaPerubahan = true;
                        break;
                    }

                    if (is_numeric($lama) && is_numeric($baru)) {
                        if (round((float) $lama, 2) !== round((float) $baru, 2)) {
                            $adaPerubahan = true;
                            break;
                        }
                    } elseif ((string) $lama !== (string) $baru) {
                        $adaPerubahan = true;
                        break;
                    }
                }

                if ($adaPerubahan) {
                    $detail = DetailKrs::with([
                        'krs.mahasiswa',
                        'kelasKuliah.mataKuliah',
                        'kelasKuliah.tahunAkademik',
                    ])->findOrFail($detailId);

                    $mahasiswa = $detail->krs->mahasiswa;
                    $kelasKuliah = $detail->kelasKuliah;
                    $mataKuliah = $kelasKuliah->mataKuliah;
                    $tahunAkademik = $kelasKuliah->tahunAkademik;

                    $riwayat = [
                        'nilai_id' => $nilai->id,
                        'dosen_id' => $dosenId,
                        'nim' => $mahasiswa->nim,
                        'nama_mahasiswa' => $mahasiswa->nama,
                        'kode_mk' => $mataKuliah->kode_mk,
                        'nama_mk' => $mataKuliah->nama_mk,
                        'nama_kelas' => $kelasKuliah->nama_kelas,
                        'tahun_akademik' => $tahunAkademik->tahun_akademik,
                        'semester' => $tahunAkademik->semester,
                    ];

                    foreach ($kolomNilai as $kolom) {
                        $riwayat[$kolom . '_lama'] = $nilaiLama[$kolom];
                        $riwayat[$kolom . '_baru'] = $nilaiBaru[$kolom];
                    }

                    RiwayatNilai::create($riwayat);
                }

                $nilai->update($nilaiBaru);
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
        $dosenId = $this->dosen()->id;

        $riwayatNilai = RiwayatNilai::query()
            ->where('dosen_id', $dosenId)
            ->with('dosen')
            ->latest()
            ->paginate(15);

        return view('dosen.riwayat.index', compact('riwayatNilai'));
    }
}