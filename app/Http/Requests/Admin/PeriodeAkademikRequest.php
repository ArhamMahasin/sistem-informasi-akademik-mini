<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pengaturan periode KRS atau periode perubahan nilai.
 * Field "jenis" menentukan periode mana yang diubah: krs atau nilai.
 */
class PeriodeAkademikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['krs', 'nilai'])],
            'dibuka' => ['required', 'boolean'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after:tanggal_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.in' => 'Jenis periode tidak dikenali.',
            'dibuka.required' => 'Status periode wajib dipilih.',
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Tanggal selesai tidak valid.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ];
    }
}
