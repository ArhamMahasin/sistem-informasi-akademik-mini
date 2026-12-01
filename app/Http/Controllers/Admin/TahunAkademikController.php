<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TahunAkademikRequest;
use App\Models\TahunAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Anggota 4 — Pengelolaan tahun akademik dan semester aktif.
 */
class TahunAkademikController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $semester = $request->query('semester');

        $tahunAkademik = TahunAkademik::query()
            ->when($cari !== '', fn ($q) => $q->where('tahun_akademik', 'like', "%{$cari}%"))
            ->when(in_array($semester, ['Ganjil', 'Genap'], true), fn ($q) => $q->where('semester', $semester))
            ->orderByDesc('tahun_akademik')
            ->orderByDesc('semester') // Genap tampil sebelum Ganjil pada tahun yang sama
            ->paginate(10)
            ->withQueryString();

        $aktif = TahunAkademik::semesterAktif();

        return view('admin.pengaturan-akademik.tahun-akademik.index', compact(
            'tahunAkademik',
            'aktif',
            'cari',
            'semester',
        ));
    }

    public function create(): View
    {
        return view('admin.pengaturan-akademik.tahun-akademik.create', [
            'tahunAkademik' => new TahunAkademik,
        ]);
    }

    public function store(TahunAkademikRequest $request): RedirectResponse
    {
        $data = TahunAkademik::create($request->validated());

        return redirect()
            ->route('admin.pengaturan.tahun-akademik.index')
            ->with('success', "Tahun akademik {$data->label} berhasil ditambahkan.");
    }

    public function edit(TahunAkademik $tahunAkademik): View
    {
        return view('admin.pengaturan-akademik.tahun-akademik.edit', compact('tahunAkademik'));
    }

    public function update(TahunAkademikRequest $request, TahunAkademik $tahunAkademik): RedirectResponse
    {
        $tahunAkademik->update($request->validated());

        return redirect()
            ->route('admin.pengaturan.tahun-akademik.index')
            ->with('success', "Tahun akademik {$tahunAkademik->label} berhasil diperbarui.");
    }

    public function destroy(TahunAkademik $tahunAkademik): RedirectResponse
    {
        if ($tahunAkademik->status_aktif) {
            return back()->with('danger', 'Semester yang sedang aktif tidak dapat dihapus. Aktifkan semester lain terlebih dahulu.');
        }

        if ($tahunAkademik->kelasKuliah()->exists() || $tahunAkademik->krs()->exists()) {
            return back()->with('danger', "Tahun akademik {$tahunAkademik->label} tidak dapat dihapus karena sudah memiliki kelas atau KRS.");
        }

        $label = $tahunAkademik->label;
        $tahunAkademik->delete();

        return redirect()
            ->route('admin.pengaturan.tahun-akademik.index')
            ->with('success', "Tahun akademik {$label} berhasil dihapus.");
    }

    /**
     * Menjadikan satu tahun akademik sebagai semester aktif.
     * Hanya boleh ada satu semester aktif; periode KRS dan nilai
     * pada semester lama otomatis ditutup.
     */
    public function aktifkan(TahunAkademik $tahunAkademik): RedirectResponse
    {
        if ($tahunAkademik->status_aktif) {
            return back()->with('info', "{$tahunAkademik->label} sudah menjadi semester aktif.");
        }

        DB::transaction(function () use ($tahunAkademik) {
            TahunAkademik::where('id', '!=', $tahunAkademik->id)->update([
                'status_aktif' => false,
                'krs_dibuka' => false,
                'nilai_dibuka' => false,
            ]);

            $tahunAkademik->update(['status_aktif' => true]);
        });

        return back()->with('success', "{$tahunAkademik->label} sekarang menjadi semester aktif.");
    }
}
