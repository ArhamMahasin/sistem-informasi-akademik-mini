<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AngkatanRequest;
use App\Models\Angkatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Anggota 3 — CRUD angkatan.
 */
class AngkatanController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        $angkatan = Angkatan::query()
            ->withCount('mahasiswa')
            ->when($cari !== '', fn ($q) => $q->where('tahun', 'like', "%{$cari}%"))
            ->orderByDesc('tahun')
            ->paginate(10)
            ->withQueryString();

        return view('admin.angkatan.index', compact('angkatan', 'cari'));
    }

    public function create(): View
    {
        return view('admin.angkatan.create', [
            'angkatan' => new Angkatan,
        ]);
    }

    public function store(AngkatanRequest $request): RedirectResponse
    {
        $data = Angkatan::create($request->validated());

        return redirect()
            ->route('admin.akademik.angkatan.index')
            ->with('success', "Angkatan {$data->tahun} berhasil ditambahkan.");
    }

    public function edit(Angkatan $angkatan): View
    {
        return view('admin.angkatan.edit', compact('angkatan'));
    }

    public function update(AngkatanRequest $request, Angkatan $angkatan): RedirectResponse
    {
        $angkatan->update($request->validated());

        return redirect()
            ->route('admin.akademik.angkatan.index')
            ->with('success', "Angkatan {$angkatan->tahun} berhasil diperbarui.");
    }

    public function destroy(Angkatan $angkatan): RedirectResponse
    {
        if ($angkatan->mahasiswa()->exists()) {
            return back()->with('danger', "Angkatan {$angkatan->tahun} tidak dapat dihapus karena masih memiliki mahasiswa.");
        }

        $tahun = $angkatan->tahun;
        $angkatan->delete();

        return redirect()
            ->route('admin.akademik.angkatan.index')
            ->with('success', "Angkatan {$tahun} berhasil dihapus.");
    }
}
