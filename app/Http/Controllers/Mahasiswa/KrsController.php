<?php

namespace App\Http\Controllers\Mahasiswa;

use Illuminate\Support\Facades\DB;
use App\Models\KelasKuliah;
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
        $request->merge(['kelas_kuliah_id' => (array) $request->input('kelas_kuliah_id')]);

        $validated = $request->validate([
            'kelas_kuliah_id' => ['required', 'array', 'max:20'],
            'kelas_kuliah_id.*' => ['integer', 'distinct', 'exists:kelas_kuliah,id'],
        ], ['kelas_kuliah_id.required' => 'Centang minimal satu kelas.']);

        $mahasiswa = Auth::user()->mahasiswa;

        if (!$mahasiswa) {
            abort(404, 'Data mahasiswa tidak ditemukan.');
        }

        // Mata kuliah wajib diproses lebih dulu. Jika satu gagal, semuanya dibatalkan.
        $kelasDipilih = KelasKuliah::with('mataKuliah')
            ->findMany($validated['kelas_kuliah_id'])
            ->sortBy(fn ($kelas) => (int) $kelas->mataKuliah->semester === (int) $mahasiswa->semester_berjalan ? 0 : 1);

        DB::transaction(function () use ($kelasDipilih, $mahasiswa, $krsService) {
            foreach ($kelasDipilih as $kelas) {
                $krsService->tambahKelas($mahasiswa, $kelas->id);
            }
        });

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