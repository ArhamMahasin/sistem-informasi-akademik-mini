<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MataKuliahRequest;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Anggota 3 — CRUD mata kuliah.
 */
class MataKuliahController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $prodi = $request->query('program_studi_id');
        $semester = $request->query('semester');

        $mataKuliah = MataKuliah::query()
            ->with('programStudi')
            ->withCount('kelasKuliah')
            ->when($cari !== '', fn ($q) => $q->where(function ($q) use ($cari) {
                $q->where('kode_mk', 'like', "%{$cari}%")
                    ->orWhere('nama_mk', 'like', "%{$cari}%");
            }))
            ->when(filled($prodi), fn ($q) => $q->where('program_studi_id', $prodi))
            ->when(filled($semester), fn ($q) => $q->where('semester', $semester))
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->paginate(10)
            ->withQueryString();

        return view('admin.mata-kuliah.index', [
            'mataKuliah' => $mataKuliah,
            'daftarProdi' => ProgramStudi::orderBy('nama_prodi')->get(),
            'cari' => $cari,
            'prodi' => $prodi,
            'semester' => $semester,
        ]);
    }

    public function create(): View
    {
        return view('admin.mata-kuliah.create', [
            'mataKuliah' => new MataKuliah,
            'daftarProdi' => ProgramStudi::orderBy('nama_prodi')->get(),
        ]);
    }

    public function store(MataKuliahRequest $request): RedirectResponse
    {
        $data = MataKuliah::create($request->validated());

        return redirect()
            ->route('admin.akademik.mata-kuliah.index')
            ->with('success', "Mata kuliah {$data->nama_mk} berhasil ditambahkan.");
    }

    public function edit(MataKuliah $mataKuliah): View
    {
        return view('admin.mata-kuliah.edit', [
            'mataKuliah' => $mataKuliah,
            'daftarProdi' => ProgramStudi::orderBy('nama_prodi')->get(),
        ]);
    }

    public function update(MataKuliahRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $mataKuliah->update($request->validated());

        return redirect()
            ->route('admin.akademik.mata-kuliah.index')
            ->with('success', "Mata kuliah {$mataKuliah->nama_mk} berhasil diperbarui.");
    }

    public function destroy(MataKuliah $mataKuliah): RedirectResponse
    {
        if ($mataKuliah->kelasKuliah()->exists()) {
            return back()->with('danger', "Mata kuliah {$mataKuliah->nama_mk} tidak dapat dihapus karena sudah memiliki kelas kuliah.");
        }

        $nama = $mataKuliah->nama_mk;
        $mataKuliah->delete();

        return redirect()
            ->route('admin.akademik.mata-kuliah.index')
            ->with('success', "Mata kuliah {$nama} berhasil dihapus.");
    }
}
