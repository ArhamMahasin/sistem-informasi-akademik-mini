<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\TahunAkademik;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AkademikController extends Controller
{
    public function index(): View
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        $tahunAktif = TahunAkademik::where('status_aktif', true)->first();

        $krsMahasiswa = $mahasiswa->krs()
            ->where('status', 'disimpan')
            ->with([
                'tahunAkademik',
                'detailKrs.krs.tahunAkademik',
                'detailKrs.nilai',
                'detailKrs.kelasKuliah.mataKuliah',
                'detailKrs.kelasKuliah.jadwalKuliah.dosen',
            ])
            ->get();

        // Mengambil seluruh detail mata kuliah dari KRS mahasiswa.
        $seluruhDetail = $krsMahasiswa
            ->flatMap(fn ($krs) => $krs->detailKrs)
            ->filter(fn ($detail) => $detail->kelasKuliah?->mataKuliah);

        // Mengambil detail mata kuliah yang sudah memiliki nilai akhir.
        $detailDenganNilai = $seluruhDetail
            ->filter(fn ($detail) => $detail->nilai?->nilai_akhir !== null);

        // Mengurutkan berdasarkan tanggal mulai periode akademik.
        $urutkanNilaiTerbaru = fn ($detail) => sprintf(
            '%s-%010d',
            $detail->krs?->tahunAkademik?->tanggal_mulai?->format('Y-m-d') ?? '0000-00-00',
            $detail->id
        );

        // Mengambil nilai terbaru untuk setiap mata kuliah.
        $nilaiTerbaru = $detailDenganNilai
            ->sortByDesc($urutkanNilaiTerbaru)
            ->unique(fn ($detail) => $detail->kelasKuliah->mataKuliah->id)
            ->values();

        // Fungsi perhitungan IP dan IPK.
        $hitungIP = function (Collection $details): float {
            $totalMutu = 0;
            $totalSks = 0;

            foreach ($details as $detail) {
                $mataKuliah = $detail->kelasKuliah?->mataKuliah;
                $nilai = $detail->nilai;

                if (!$mataKuliah || !$nilai || $nilai->bobot === null) {
                    continue;
                }

                $sks = $mataKuliah->sks;

                $totalMutu += $sks * $nilai->bobot;
                $totalSks += $sks;
            }

            return $totalSks > 0
                ? round($totalMutu / $totalSks, 2)
                : 0.0;
        };

        // Mengambil mata kuliah dari semester akademik aktif.
        $detailSemesterAktif = $tahunAktif
            ? $krsMahasiswa
                ->where('tahun_akademik_id', $tahunAktif->id)
                ->flatMap(fn ($krs) => $krs->detailKrs)
                ->filter(fn ($detail) => $detail->kelasKuliah?->mataKuliah)
            : collect();

        // IP dihitung dari nilai yang sudah tersedia pada semester aktif.
        $ip = $hitungIP(
            $detailSemesterAktif->filter(
                fn ($detail) =>
                    $detail->nilai?->nilai_akhir !== null &&
                    $detail->nilai?->bobot !== null
            )
        );

        // IPK menggunakan nilai terbaru dari setiap mata kuliah.
        $ipk = $hitungIP(
            $nilaiTerbaru->filter(
                fn ($detail) => $detail->nilai?->bobot !== null
            )
        );

        // SKS lulus menghitung nilai terbaru A, B, C, atau D.
        $totalSksLulus = $nilaiTerbaru
            ->filter(
                fn ($detail) => in_array(
                    $detail->nilai?->nilai_huruf,
                    ['A', 'B', 'C', 'D'],
                    true
                )
            )
            ->sum(fn ($detail) => $detail->kelasKuliah->mataKuliah->sks);

        // Mengurutkan jadwal berdasarkan hari dan jam.
        $urutanHari = [
            'Senin' => 1,
            'Selasa' => 2,
            'Rabu' => 3,
            'Kamis' => 4,
            'Jumat' => 5,
            'Sabtu' => 6,
            'Minggu' => 7,
        ];

        $jadwalKuliah = $detailSemesterAktif
            ->flatMap(fn ($detail) => $detail->kelasKuliah?->jadwalKuliah ?? collect())
            ->sortBy(
                fn ($jadwal) => sprintf(
                    '%02d-%s',
                    $urutanHari[$jadwal->hari] ?? 8,
                    $jadwal->jam_mulai
                )
            )
            ->values();

        // Riwayat menampilkan seluruh percobaan nilai.
        $riwayatNilai = $detailDenganNilai
            ->sortByDesc($urutkanNilaiTerbaru)
            ->values();

        return view('mahasiswa.akademik.index', compact(
            'mahasiswa',
            'tahunAktif',
            'ip',
            'ipk',
            'totalSksLulus',
            'jadwalKuliah',
            'riwayatNilai'
        ));
    }
}
