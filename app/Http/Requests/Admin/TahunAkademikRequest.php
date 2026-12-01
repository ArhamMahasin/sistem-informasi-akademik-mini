<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TahunAkademikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        // Saat edit, data yang sedang diubah dikecualikan dari cek unik.
        $id = $this->route('tahunAkademik')?->id;

        return [
            'tahun_akademik' => [
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_akademik', 'tahun_akademik')
                    ->where('semester', $this->input('semester'))
                    ->ignore($id),
            ],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ];
    }

    /**
     * Tahun kedua harus tepat satu tahun setelah tahun pertama (2026/2027).
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $nilai = (string) $this->input('tahun_akademik');

                if (! preg_match('/^(\d{4})\/(\d{4})$/', $nilai, $cocok)) {
                    return;
                }

                if ((int) $cocok[2] !== (int) $cocok[1] + 1) {
                    $validator->errors()->add(
                        'tahun_akademik',
                        'Tahun kedua harus satu tahun setelah tahun pertama, contoh 2026/2027.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_akademik.required' => 'Tahun akademik wajib diisi.',
            'tahun_akademik.regex' => 'Format tahun akademik harus seperti 2026/2027.',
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
