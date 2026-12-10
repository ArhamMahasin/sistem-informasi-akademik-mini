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
            'tahunAkademik' => new TahunAkademik(),
            'opsiTahun' => TahunAkademikRequest::opsiTahun(),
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
        return view('admin.pengaturan-akademik.tahun-akademik.edit', [
            'tahunAkademik' => $tahunAkademik,
            'opsiTahun' => TahunAkademikRequest::opsiTahun($tahunAkademik->tahun_akademik),
        ]);
    }

    public function update(TahunAkademikRequest $request, TahunAkademik $tahunAkademik): RedirectResponse
    {
        $ditutup = DB::transaction(function () use ($request, $tahunAkademik) {
            $tahunAkademik->update($request->validated());

            return $this->tutupPeriodeDiLuarRentang($tahunAkademik->refresh());
        });

        $respons = redirect()
            ->route('admin.pengaturan.tahun-akademik.index')
            ->with('success', "Tahun akademik {$tahunAkademik->label} berhasil diperbarui.");

        if ($ditutup !== []) {
            $respons->with(
                'warning',
                'Periode ' . implode(' dan ', $ditutup) . ' ditutup dan jadwalnya dihapus karena berada di luar rentang semester yang baru. Atur ulang di tab Periode KRS & Nilai.'
            );
        }

        return $respons;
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
     * - Semua baris dikunci, jadi dua aktivasi bersamaan antri satu per satu.
     * - Semester lain dinonaktifkan dan periode KRS/nilainya ditutup.
     * - Semester yang diaktifkan selalu mulai dengan periode tertutup
     *   (admin membuka kembali secara manual).
     */
    public function aktifkan(TahunAkademik $tahunAkademik): RedirectResponse
    {
        $sudahAktif = DB::transaction(function () use ($tahunAkademik) {
            $semua = TahunAkademik::lockForUpdate()->get();
            $target = $semua->firstWhere('id', $tahunAkademik->id);

            abort_unless($target, 404);

            if ($target->status_aktif) {
                return true;
            }

            TahunAkademik::query()->update([
                'status_aktif' => false,
                'krs_dibuka' => false,
                'nilai_dibuka' => false,
            ]);

            $target->update([
                'status_aktif' => true,
                'krs_dibuka' => false,
                'nilai_dibuka' => false,
            ]);

            return false;
        });

        if ($sudahAktif) {
            return back()->with('info', "{$tahunAkademik->label} sudah menjadi semester aktif.");
        }

        return back()->with('success', "{$tahunAkademik->label} sekarang menjadi semester aktif. Periode KRS dan nilai dalam keadaan tertutup; atur dan buka kembali secara manual.");
    }

    /**
     * Setelah tanggal semester berubah, periode KRS/nilai yang keluar dari rentang
     * semester ditutup dan tanggalnya dihapus. Mengembalikan nama periode yang ditutup.
     */
    private function tutupPeriodeDiLuarRentang(TahunAkademik $tahun): array
    {
        $awal = $tahun->tanggal_mulai->copy()->startOfDay();
        $akhir = $tahun->tanggal_selesai->copy()->endOfDay();
        $ditutup = [];

        foreach (['krs' => 'pengisian KRS', 'nilai' => 'perubahan nilai'] as $jenis => $nama) {
            $mulai = $tahun->{"tanggal_mulai_{$jenis}"};
            $selesai = $tahun->{"tanggal_selesai_{$jenis}"};

            if (! $mulai && ! $selesai) {
                continue;
            }

            $keluar = ($mulai && ($mulai->lt($awal) || $mulai->gt($akhir)))
                || ($selesai && ($selesai->lt($awal) || $selesai->gt($akhir)));

            if ($keluar) {
                $tahun->update([
                    "{$jenis}_dibuka" => false,
                    "tanggal_mulai_{$jenis}" => null,
                    "tanggal_selesai_{$jenis}" => null,
                ]);

                $ditutup[] = $nama;
            }
        }

        return $ditutup;
    }
}