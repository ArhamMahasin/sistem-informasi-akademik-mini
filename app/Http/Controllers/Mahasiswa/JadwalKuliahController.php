<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\TahunAkademik;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class JadwalKuliahController extends Controller
{
    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function index(): View
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        $tahunAktif = TahunAkademik::semesterAktif();

        // Jadwal hanya berasal dari KRS yang sudah disimpan pada semester aktif.
        $krs = $tahunAktif
            ? $mahasiswa->krs()
                ->where('tahun_akademik_id', $tahunAktif->id)
                ->where('status', 'disimpan')
                ->with([
                    'detailKrs.kelasKuliah.mataKuliah',
                    'detailKrs.kelasKuliah.jadwalKuliah.dosen',
                ])
                ->first()
            : null;

        $entri = collect();

        if ($krs) {
            $entri = $krs->detailKrs
                ->filter(fn ($detail) => $detail->kelasKuliah?->mataKuliah)
                ->flatMap(function ($detail) {
                    $kelas = $detail->kelasKuliah;

                    return $kelas->jadwalKuliah->map(fn ($jadwal) => (object) [
                        'hari' => $jadwal->hari,
                        'jam_mulai' => $jadwal->jam_mulai,
                        'jam_selesai' => $jadwal->jam_selesai,
                        'ruangan' => $jadwal->ruangan,
                        'kode_mk' => $kelas->mataKuliah->kode_mk,
                        'nama_mk' => $kelas->mataKuliah->nama_mk,
                        'sks' => $kelas->mataKuliah->sks,
                        'kelas' => $kelas->nama_kelas,
                        'dosen' => $jadwal->dosen?->nama,
                    ]);
                });
        }

        // Kelompokkan per hari sesuai urutan Senin-Minggu, urut jam di tiap hari.
        $jadwalPerHari = collect(self::HARI)
            ->mapWithKeys(fn ($hari) => [
                $hari => $entri->where('hari', $hari)->sortBy('jam_mulai')->values(),
            ])
            ->filter(fn ($daftar) => $daftar->isNotEmpty());

        $totalMataKuliah = $krs?->detailKrs->count() ?? 0;
        $totalSks = $krs?->total_sks ?? 0;

        return view('mahasiswa.jadwal.index', compact(
            'mahasiswa',
            'tahunAktif',
            'krs',
            'jadwalPerHari',
            'totalMataKuliah',
            'totalSks'
        ));
    }
}