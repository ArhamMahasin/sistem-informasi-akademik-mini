<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramStudiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_prodi' => strtoupper(trim((string) $this->input('kode_prodi'))),
            'nama_prodi' => trim((string) $this->input('nama_prodi')),
        ]);
    }

    public function rules(): array
    {
        // Saat edit, data yang sedang diubah dikecualikan dari cek unik.
        $id = $this->route('programStudi')?->id;

        return [
            'kode_prodi' => [
                'required',
                'string',
                'max:20',
                Rule::unique('program_studi', 'kode_prodi')->ignore($id),
            ],
            'nama_prodi' => ['required', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode_prodi' => 'kode program studi',
            'nama_prodi' => 'nama program studi',
        ];
    }

    public function messages(): array
    {
        return [
            'kode_prodi.unique' => 'Kode program studi sudah digunakan.',
        ];
    }
}
