<?php

namespace App\Http\Requests\Admin;

use App\Models\TahunAkademik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TahunAkademikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * Pilihan dropdown tahun akademik: 2024/2025 sampai 6 tahun ke depan.
     * Saat mengubah data lama yang nilainya di luar daftar, nilai itu ikut ditampilkan.
     */
    public static function opsiTahun(?string $tambahan = null): array
    {
        $opsi = [];

        foreach (range(2024, now()->year + 6) as $tahun) {
            $opsi[] = $tahun . '/' . ($tahun + 1);
        }

        if ($tambahan && ! in_array($tambahan, $opsi, true)) {
            $opsi[] = $tambahan;
            sort($opsi);
        }

        return $opsi;
    }

    public function rules(): array
    {
        // Saat edit, data yang sedang diubah dikecualikan dari cek unik dan daftar pilihan.
        $sedangDiubah = $this->route('tahunAkademik');

        return [
            'tahun_akademik' => [
                'required',
                'string',
                Rule::in(self::opsiTahun($sedangDiubah?->tahun_akademik)),
                Rule::unique('tahun_akademik', 'tahun_akademik')
                    ->where('semester', $this->input('semester'))
                    ->ignore($sedangDiubah?->id),
            ],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Lanjut hanya jika aturan dasar sudah lolos.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $tahun = (string) $this->input('tahun_akademik');
                $semester = (string) $this->input('semester');
                [$tahun1, $tahun2] = array_map('intval', explode('/', $tahun));

                $mulai = Carbon::parse($this->input('tanggal_mulai'))->startOfDay();
                $selesai = Carbon::parse($this->input('tanggal_selesai'))->endOfDay();

                // 1. Tanggal harus berada di dalam tahun akademik (1 Agustus – 31 Juli).
                $awalTahun = Carbon::create($tahun1, 8, 1, 0, 0, 0);
                $akhirTahun = Carbon::create($tahun2, 7, 31, 23, 59, 59);
                $rentangTahun = $awalTahun->format('d/m/Y') . ' – ' . $akhirTahun->format('d/m/Y');

                if ($mulai->lt($awalTahun) || $mulai->gt($akhirTahun)) {
                    $validator->errors()->add('tanggal_mulai', "Tanggal mulai harus berada dalam tahun akademik {$tahun} ({$rentangTahun}).");
                }

                if ($selesai->lt($awalTahun) || $selesai->gt($akhirTahun)) {
                    $validator->errors()->add('tanggal_selesai', "Tanggal selesai harus berada dalam tahun akademik {$tahun} ({$rentangTahun}).");
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // 2. Tidak boleh tumpang tindih dengan semester lain.
                $idIni = $this->route('tahunAkademik')?->id;
                $lain = TahunAkademik::query()
                    ->when($idIni, fn ($q) => $q->where('id', '!=', $idIni))
                    ->get();

                foreach ($lain as $t) {
                    $tMulai = $t->tanggal_mulai->copy()->startOfDay();
                    $tSelesai = $t->tanggal_selesai->copy()->endOfDay();

                    if ($mulai->lte($tSelesai) && $selesai->gte($tMulai)) {
                        $validator->errors()->add(
                            'tanggal_mulai',
                            "Rentang tanggal bertumpang tindih dengan {$t->label} ({$tMulai->format('d/m/Y')} – {$tSelesai->format('d/m/Y')}). Semester tidak boleh saling tumpang tindih."
                        );

                        return;
                    }
                }

                // 3. Dalam tahun akademik yang sama, Genap harus mulai setelah Ganjil selesai.
                $pasangan = $lain->first(fn ($t) => $t->tahun_akademik === $tahun && $t->semester !== $semester);

                if ($pasangan) {
                    $pMulai = $pasangan->tanggal_mulai->copy()->startOfDay();
                    $pSelesai = $pasangan->tanggal_selesai->copy()->endOfDay();

                    if ($semester === 'Genap' && $mulai->lte($pSelesai)) {
                        $validator->errors()->add('tanggal_mulai', "Semester Genap harus mulai setelah semester Ganjil {$tahun} selesai ({$pSelesai->format('d/m/Y')}).");
                    }

                    if ($semester === 'Ganjil' && $selesai->gte($pMulai)) {
                        $validator->errors()->add('tanggal_selesai', "Semester Ganjil harus selesai sebelum semester Genap {$tahun} dimulai ({$pMulai->format('d/m/Y')}).");
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_akademik.required' => 'Tahun akademik wajib dipilih.',
            'tahun_akademik.in' => 'Pilih tahun akademik dari daftar.',
            'tahun_akademik.unique' => 'Tahun akademik dengan semester ini sudah ada.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus Ganjil atau Genap.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date' => 'Tanggal selesai tidak valid.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ];
    }
}