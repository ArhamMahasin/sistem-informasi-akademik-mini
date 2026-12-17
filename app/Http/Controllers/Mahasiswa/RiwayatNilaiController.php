<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\DetailKrs;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class RiwayatNilaiController extends Controller
{
    public function index(): View
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        // Seluruh mata kuliah yang sudah memiliki nilai akhir (dari KRS yang disimpan).
        $detailBernilai = DetailKrs::query()
            ->whereHas('krs', fn ($q) => $q
                ->where('mahasiswa_id', $mahasiswa->id)
                ->where('status', 'disimpan'))
            ->whereHas('nilai', fn ($q) => $q->whereNotNull('nilai_akhir'))
            ->with(['nilai', 'krs.tahunAkademik', 'kelasKuliah.mataKuliah'])
            ->get()
            ->filter(fn ($detail) => $detail->kelasKuliah?->mataKuliah);

        $hitungIp = function (Collection $details): float {
            $sks = $details->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks);
            $mutu = $details->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks * ($d->nilai->bobot ?? 0));

            return $sks > 0 ? round($mutu / $sks, 2) : 0.0;
        };

        // Kelompokkan per semester, semester terbaru di atas.
        $perSemester = $detailBernilai
            ->groupBy(fn ($d) => $d->krs->tahun_akademik_id)
            ->map(function (Collection $details) use ($hitungIp) {
                $tahun = $details->first()->krs->tahunAkademik;

                return (object) [
                    'label' => $tahun ? $tahun->label : '-',
                    'mulai' => $tahun?->tanggal_mulai?->format('Y-m-d') ?? '0000-00-00',
                    'rincian' => $details->sortBy(fn ($d) => $d->kelasKuliah->mataKuliah->kode_mk)->values(),
                    'sks' => $details->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks),
                    'ip' => $hitungIp($details),
                ];
            })
            ->sortByDesc('mulai')
            ->values();

        // IPK dan SKS lulus memakai nilai terbaru tiap mata kuliah.
        $nilaiTerbaru = $detailBernilai
            ->sortByDesc(fn ($d) => sprintf(
                '%s-%010d',
                $d->krs?->tahunAkademik?->tanggal_mulai?->format('Y-m-d') ?? '0000-00-00',
                $d->id
            ))
            ->unique(fn ($d) => $d->kelasKuliah->mataKuliah->id)
            ->filter(fn ($d) => $d->nilai->bobot !== null);

        $ipk = $hitungIp($nilaiTerbaru);

        $sksLulus = $nilaiTerbaru
            ->filter(fn ($d) => in_array($d->nilai->nilai_huruf, ['A', 'B', 'C', 'D'], true))
            ->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks);

        return view('mahasiswa.riwayat-nilai.index', compact(
            'mahasiswa',
            'perSemester',
            'ipk',
            'sksLulus'
        ));
    }
}