<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AngkatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $id = $this->route('angkatan')?->id;

        return [
            'tahun' => [
                'required',
                'integer',
                'digits:4',
                'min:2000',
                'max:'.(now()->year + 1),
                Rule::unique('angkatan', 'tahun')->ignore($id),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'tahun' => 'tahun angkatan',
        ];
    }

    public function messages(): array
    {
        return [
            'tahun.unique' => 'Angkatan tahun tersebut sudah terdaftar.',
        ];
    }
}
