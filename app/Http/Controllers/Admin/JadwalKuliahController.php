<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JadwalKuliahRequest;
use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\KelasKuliah;
use App\Models\TahunAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Anggota 3 — CRUD jadwal kuliah beserta pencegahan jadwal bentrok.
 */
class JadwalKuliahController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $tahun = $request->query('tahun_akademik_id');
        $hari = $request->query('hari');

        $urutanHari = collect(JadwalKuliahRequest::HARI)
            ->map(fn ($nama, $i) => "WHEN '{$nama}' THEN ".($i + 1))
            ->implode(' ');

        $jadwal = JadwalKuliah::query()
            ->with(['kelasKuliah.mataKuliah', 'kelasKuliah.tahunAkademik', 'dosen'])
            ->when($cari !== '', fn ($q) => $q->where(function ($q) use ($cari) {
                $q->where('ruangan', 'like', "%{$cari}%")
                    ->orWhereHas('dosen', fn ($d) => $d->where('nama', 'like', "%{$cari}%"))
                    ->orWhereHas('kelasKuliah.mataKuliah', fn ($m) => $m
                        ->where('kode_mk', 'like', "%{$cari}%")
                        ->orWhere('nama_mk', 'like', "%{$cari}%"));
            }))
            ->when(filled($tahun), fn ($q) => $q->whereHas('kelasKuliah', fn ($k) => $k->where('tahun_akademik_id', $tahun)))
            ->when(filled($hari), fn ($q) => $q->where('hari', $hari))
            ->orderByRaw("CASE hari {$urutanHari} ELSE 99 END")
            ->orderBy('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('admin.jadwal.index', [
            'jadwal' => $jadwal,
            'daftarTahunAkademik' => $this->daftarTahunAkademik(),
            'daftarHari' => JadwalKuliahRequest::HARI,
            'cari' => $cari,
            'tahun' => $tahun,
            'hari' => $hari,
        ]);
    }

    public function create(Request $request): View
    {
        // Tombol "+ Jadwal" pada daftar kelas mengirim kelas_kuliah_id.
        $jadwal = new JadwalKuliah([
            'kelas_kuliah_id' => $request->query('kelas_kuliah_id'),
        ]);

        return view('admin.jadwal.create', $this->dataForm($jadwal));
    }

    public function store(JadwalKuliahRequest $request): RedirectResponse
    {
        JadwalKuliah::create($request->validated());

        return redirect()
            ->route('admin.akademik.jadwal-kuliah.index')
            ->with('success', 'Jadwal kuliah berhasil ditambahkan.');
    }

    public function edit(JadwalKuliah $jadwalKuliah): View
    {
        return view('admin.jadwal.edit', $this->dataForm($jadwalKuliah));
    }

    public function update(JadwalKuliahRequest $request, JadwalKuliah $jadwalKuliah): RedirectResponse
    {
        $jadwalKuliah->update($request->validated());

        return redirect()
            ->route('admin.akademik.jadwal-kuliah.index')
            ->with('success', 'Jadwal kuliah berhasil diperbarui.');
    }

    public function destroy(JadwalKuliah $jadwalKuliah): RedirectResponse
    {
        $jadwalKuliah->delete();

        return redirect()
            ->route('admin.akademik.jadwal-kuliah.index')
            ->with('success', 'Jadwal kuliah berhasil dihapus.');
    }

    private function dataForm(JadwalKuliah $jadwal): array
    {
        return [
            'jadwalKuliah' => $jadwal,
            'daftarKelas' => KelasKuliah::with(['mataKuliah', 'tahunAkademik'])
                ->orderByDesc('tahun_akademik_id')
                ->orderBy('mata_kuliah_id')
                ->orderBy('nama_kelas')
                ->get(),
            'daftarDosen' => Dosen::orderBy('nama')->get(),
            'daftarHari' => JadwalKuliahRequest::HARI,
        ];
    }

    private function daftarTahunAkademik()
    {
        return TahunAkademik::orderByDesc('tahun_akademik')->orderBy('semester')->get();
    }
}
