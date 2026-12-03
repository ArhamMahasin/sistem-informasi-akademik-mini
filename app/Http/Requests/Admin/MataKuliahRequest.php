<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MataKuliahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_mk' => strtoupper(trim((string) $this->input('kode_mk'))),
            'nama_mk' => trim((string) $this->input('nama_mk')),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('mataKuliah')?->id;

        return [
            'kode_mk' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mata_kuliah', 'kode_mk')->ignore($id),
            ],
            'nama_mk' => ['required', 'string', 'max:150'],
            'program_studi_id' => ['required', 'integer', Rule::exists('program_studi', 'id')],
            'semester' => ['required', 'integer', 'between:1,8'],
            'sks' => ['required', 'integer', 'between:1,6'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode_mk' => 'kode mata kuliah',
            'nama_mk' => 'nama mata kuliah',
            'program_studi_id' => 'program studi',
            'semester' => 'semester',
            'sks' => 'SKS',
        ];
    }

    public function messages(): array
    {
        return [
            'kode_mk.unique' => 'Kode mata kuliah sudah digunakan.',
        ];
    }
}
