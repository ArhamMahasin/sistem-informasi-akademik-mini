<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProgramStudiRequest;
use App\Models\ProgramStudi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Anggota 3 — CRUD program studi.
 */
class ProgramStudiController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        $programStudi = ProgramStudi::query()
            ->withCount(['mahasiswa', 'dosen', 'mataKuliah'])
            ->when($cari !== '', fn ($q) => $q->where(function ($q) use ($cari) {
                $q->where('kode_prodi', 'like', "%{$cari}%")
                    ->orWhere('nama_prodi', 'like', "%{$cari}%");
            }))
            ->orderBy('kode_prodi')
            ->paginate(10)
            ->withQueryString();

        return view('admin.program-studi.index', compact('programStudi', 'cari'));
    }

    public function create(): View
    {
        return view('admin.program-studi.create', [
            'programStudi' => new ProgramStudi,
        ]);
    }

    public function store(ProgramStudiRequest $request): RedirectResponse
    {
        $data = ProgramStudi::create($request->validated());

        return redirect()
            ->route('admin.akademik.program-studi.index')
            ->with('success', "Program studi {$data->nama_prodi} berhasil ditambahkan.");
    }

    public function edit(ProgramStudi $programStudi): View
    {
        return view('admin.program-studi.edit', compact('programStudi'));
    }

    public function update(ProgramStudiRequest $request, ProgramStudi $programStudi): RedirectResponse
    {
        $programStudi->update($request->validated());

        return redirect()
            ->route('admin.akademik.program-studi.index')
            ->with('success', "Program studi {$programStudi->nama_prodi} berhasil diperbarui.");
    }

    public function destroy(ProgramStudi $programStudi): RedirectResponse
    {
        if (
            $programStudi->mahasiswa()->exists()
            || $programStudi->dosen()->exists()
            || $programStudi->mataKuliah()->exists()
        ) {
            return back()->with('danger', "Program studi {$programStudi->nama_prodi} tidak dapat dihapus karena masih dipakai oleh mahasiswa, dosen, atau mata kuliah.");
        }

        $nama = $programStudi->nama_prodi;
        $programStudi->delete();

        return redirect()
            ->route('admin.akademik.program-studi.index')
            ->with('success', "Program studi {$nama} berhasil dihapus.");
    }
}
