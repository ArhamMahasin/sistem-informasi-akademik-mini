<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\Mahasiswa\KrsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KrsController extends Controller
{
    public function index(KrsService $krsService): View
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        $tahunAktif = $krsService->getTahunAkademikAktif();

        if (!$tahunAktif) {
            return view('mahasiswa.krs.index', [
                'mahasiswa' => $mahasiswa,
                'tahunAktif' => null,
                'krs' => null,
                'batasSks' => 24,
                'ipSebelumnya' => null,
                'totalSksWajib' => 0,
                'sisaSks' => 24,
                'periodeKrsDibuka' => false,
                'kelasWajib' => collect(),
                'kelasTambahan' => collect(),
            ]);
        }

        $ipSebelumnya = $krsService->hitungIpSebelumnya(
            $mahasiswa,
            $tahunAktif
        );

        $batasSks = $krsService->hitungBatasSks($ipSebelumnya);

        $krs = $mahasiswa->krs()
            ->where('tahun_akademik_id', $tahunAktif->id)
            ->with([
                'detailKrs.kelasKuliah.mataKuliah',
                'detailKrs.kelasKuliah.jadwalKuliah.dosen',
            ])
            ->first();

        $kelasWajib = $krsService->getKelasWajib(
            $mahasiswa,
            $tahunAktif
        );

        $kelasTambahan = $krsService->getKelasTambahan(
            $mahasiswa,
            $tahunAktif
        );

        $totalSksWajib = $krsService->hitungTotalSksWajib(
            $mahasiswa,
            $tahunAktif
        );

        $totalSksDipilih = $krs
            ? $krsService->hitungTotalSks($krs)
            : 0;

        $sisaSks = max(0, $batasSks - $totalSksDipilih);

        $periodeKrsDibuka = $tahunAktif->krs_dibuka
            && $tahunAktif->tanggal_mulai_krs !== null
            && $tahunAktif->tanggal_selesai_krs !== null
            && now()->between(
                $tahunAktif->tanggal_mulai_krs,
                $tahunAktif->tanggal_selesai_krs
            );

        return view('mahasiswa.krs.index', compact(
            'mahasiswa',
            'tahunAktif',
            'krs',
            'batasSks',
            'ipSebelumnya',
            'totalSksWajib',
            'sisaSks',
            'periodeKrsDibuka',
            'kelasWajib',
            'kelasTambahan'
        ));
    }

    public function tambah(Request $request, KrsService $krsService): RedirectResponse
    {
        $validated = $request->validate([
            'kelas_kuliah_id' => ['required', 'integer', 'exists:kelas_kuliah,id'],
        ]);

        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        $krsService->tambahKelas(
            $mahasiswa,
            (int) $validated['kelas_kuliah_id']
        );

        return redirect()
            ->route('mahasiswa.krs.index')
            ->with('success', 'Kelas berhasil ditambahkan ke KRS.');
    }

    public function hapus(int $detailKrs, KrsService $krsService): RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        $krsService->hapusKelas($mahasiswa, $detailKrs);

        return redirect()
            ->route('mahasiswa.krs.index')
            ->with('success', 'Kelas berhasil dihapus dari KRS.');
    }

    public function simpan(KrsService $krsService): RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        $krsService->simpanKrs($mahasiswa);

        return redirect()
            ->route('mahasiswa.krs.index')
            ->with('success', 'KRS berhasil disimpan dan tidak dapat diubah lagi.');
    }
}