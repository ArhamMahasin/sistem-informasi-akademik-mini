<?php

namespace App\Http\Requests\Admin;

use App\Models\MataKuliah;
use App\Models\TahunAkademik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KelasKuliahRequest extends FormRequest
{
    /** Kapasitas maksimal satu kelas sesuai dokumen perencanaan. */
    public const KAPASITAS_MAKSIMAL = 35;

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $kelas = $this->route('kelasKuliah');

        return [
            'mata_kuliah_id' => ['required', 'integer', Rule::exists('mata_kuliah', 'id')],
            'tahun_akademik_id' => ['required', 'integer', Rule::exists('tahun_akademik', 'id')],
            'nama_kelas' => [
                'required',
                Rule::in(['A', 'B', 'C', 'D']),
                // Satu mata kuliah hanya boleh punya satu kelas dengan nama
                // yang sama pada tahun akademik yang sama.
                Rule::unique('kelas_kuliah', 'nama_kelas')
                    ->where('mata_kuliah_id', $this->input('mata_kuliah_id'))
                    ->where('tahun_akademik_id', $this->input('tahun_akademik_id'))
                    ->ignore($kelas?->id),
            ],
            'kapasitas' => ['required', 'integer', 'between:1,'.self::KAPASITAS_MAKSIMAL],
        ];
    }

    /**
     * Aturan yang membutuhkan data dari database.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $mataKuliah = MataKuliah::find($this->integer('mata_kuliah_id'));
            $tahunAkademik = TahunAkademik::find($this->integer('tahun_akademik_id'));

            // Mata kuliah semester ganjil hanya dibuka pada semester Ganjil,
            // dan sebaliknya untuk semester genap.
            if ($mataKuliah && $tahunAkademik) {
                $ganjil = $mataKuliah->semester % 2 === 1;

                if ($ganjil !== ($tahunAkademik->semester === 'Ganjil')) {
                    $validator->errors()->add(
                        'mata_kuliah_id',
                        "Mata kuliah semester {$mataKuliah->semester} hanya dapat dibuka pada semester ".($ganjil ? 'Ganjil' : 'Genap').'.'
                    );
                }
            }

            // Perlindungan data kelas yang sudah dipilih mahasiswa.
            $kelas = $this->route('kelasKuliah');

            if ($kelas) {
                $terisi = $kelas->detailKrs()->count();

                if ($terisi > 0 && $this->integer('kapasitas') < $terisi) {
                    $validator->errors()->add(
                        'kapasitas',
                        "Kapasitas tidak boleh di bawah jumlah mahasiswa yang sudah terdaftar ({$terisi})."
                    );
                }

                if (
                    $terisi > 0
                    && (
                        $this->integer('mata_kuliah_id') !== $kelas->mata_kuliah_id
                        || $this->integer('tahun_akademik_id') !== $kelas->tahun_akademik_id
                    )
                ) {
                    $validator->errors()->add(
                        'mata_kuliah_id',
                        'Mata kuliah dan tahun akademik tidak dapat diubah karena kelas sudah dipilih mahasiswa.'
                    );
                }
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'mata_kuliah_id' => 'mata kuliah',
            'tahun_akademik_id' => 'tahun akademik',
            'nama_kelas' => 'nama kelas',
            'kapasitas' => 'kapasitas',
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kelas.unique' => 'Kelas tersebut sudah ada untuk mata kuliah dan tahun akademik yang dipilih.',
            'kapasitas.between' => 'Kapasitas harus antara 1 sampai '.self::KAPASITAS_MAKSIMAL.' mahasiswa.',
        ];
    }
}
