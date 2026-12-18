<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasKuliahRequest;
use App\Models\KelasKuliah;
use App\Models\MataKuliah;
use App\Models\TahunAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Anggota 3 — CRUD kelas kuliah.
 */
class KelasKuliahController extends Controller
{
    /** Membuka (7 hari) atau menutup izin koreksi nilai untuk kelas semester lama. */
    public function koreksiNilai(Request $request, KelasKuliah $kelasKuliah)
    {
        $buka = $request->boolean('buka');
        $kelasKuliah->forceFill(['koreksi_nilai_sampai' => $buka ? now()->addDays(7) : null])->save();

        return back()->with('success', $buka
            ? 'Koreksi nilai dibuka selama 7 hari untuk kelas ini.'
            : 'Koreksi nilai ditutup.');
    }

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $tahun = $request->query('tahun_akademik_id');
        $namaKelas = $request->query('nama_kelas');

        $kelasKuliah = KelasKuliah::query()
            ->with(['mataKuliah', 'tahunAkademik'])
            ->withCount([
                'detailKrs',
                'jadwalKuliah',
                'detailKrs as tersimpan_count' => fn ($q) => $q->whereHas('krs', fn ($k) => $k->where('status', 'disimpan')),
                'detailKrs as draf_count' => fn ($q) => $q->whereHas('krs', fn ($k) => $k->where('status', '!=', 'disimpan')),
            ])
            ->when($cari !== '', fn ($q) => $q->whereHas('mataKuliah', function ($m) use ($cari) {
                $m->where('kode_mk', 'like', "%{$cari}%")
                    ->orWhere('nama_mk', 'like', "%{$cari}%");
            }))
            ->when(filled($tahun), fn ($q) => $q->where('tahun_akademik_id', $tahun))
            ->when(filled($namaKelas), fn ($q) => $q->where('nama_kelas', $namaKelas))
            ->orderByDesc('tahun_akademik_id')
            ->orderBy('mata_kuliah_id')
            ->orderBy('nama_kelas')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kelas.index', [
            'kelasKuliah' => $kelasKuliah,
            'daftarTahunAkademik' => $this->daftarTahunAkademik(),
            'cari' => $cari,
            'tahun' => $tahun,
            'namaKelas' => $namaKelas,
        ]);
    }

    public function create(): View
    {
        $kelas = new KelasKuliah([
            'kapasitas' => KelasKuliahRequest::KAPASITAS_MAKSIMAL,
            'tahun_akademik_id' => TahunAkademik::where('status_aktif', true)->value('id'),
        ]);

        return view('admin.kelas.create', $this->dataForm($kelas));
    }

    public function store(KelasKuliahRequest $request): RedirectResponse
    {
        $kelas = KelasKuliah::create($request->validated());
        $kelas->load('mataKuliah');

        return redirect()
            ->route('admin.akademik.kelas-kuliah.index')
            ->with('success', "Kelas {$kelas->nama_kelas} untuk {$kelas->mataKuliah->nama_mk} berhasil ditambahkan.");
    }

    public function edit(KelasKuliah $kelasKuliah): View
    {
        return view('admin.kelas.edit', $this->dataForm($kelasKuliah));
    }

    public function update(KelasKuliahRequest $request, KelasKuliah $kelasKuliah): RedirectResponse
    {
        $kelasKuliah->update($request->validated());
        $kelasKuliah->load('mataKuliah');

        return redirect()
            ->route('admin.akademik.kelas-kuliah.index')
            ->with('success', "Kelas {$kelasKuliah->nama_kelas} untuk {$kelasKuliah->mataKuliah->nama_mk} berhasil diperbarui.");
    }

    public function destroy(KelasKuliah $kelasKuliah): RedirectResponse
    {
        if ($kelasKuliah->detailKrs()->exists()) {
            return back()->with('danger', 'Kelas tidak dapat dihapus karena sudah dipilih mahasiswa pada KRS.');
        }

        $kelasKuliah->load('mataKuliah');
        $label = "{$kelasKuliah->nama_kelas} untuk {$kelasKuliah->mataKuliah->nama_mk}";

        // Jadwal milik kelas ikut terhapus (cascade di database).
        $kelasKuliah->delete();

        return redirect()
            ->route('admin.akademik.kelas-kuliah.index')
            ->with('success', "Kelas {$label} berhasil dihapus.");
    }

    private function dataForm(KelasKuliah $kelas): array
    {
        return [
            'kelasKuliah' => $kelas,
            'kelasSudahDipilih' => $kelas->exists && $kelas->detailKrs()->exists(),
            'jumlahMahasiswaTerdaftar' => $kelas->exists ? $kelas->detailKrs()->count() : 0,
            'daftarMataKuliah' => MataKuliah::orderBy('semester')->orderBy('kode_mk')->get(),
            'daftarTahunAkademik' => $this->daftarTahunAkademik(),
        ];
    }

    private function daftarTahunAkademik()
    {
        return TahunAkademik::orderByDesc('tahun_akademik')->orderBy('semester')->get();
    }
}