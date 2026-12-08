<?php

namespace App\Http\Requests\Admin;

use App\Models\TahunAkademik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PeriodeAkademikRequest extends FormRequest
{
    /** Format yang dikirim input datetime-local, contoh 2026-12-08T08:00 */
    private const FORMAT = 'Y-m-d\TH:i';

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        // Tanggal wajib diisi saat periode akan DIBUKA. Kalau belum ada semester aktif,
        // controller yang menolak dengan pesan peringatan (periode tidak bisa dibuka).
        $wajibTanggal = $this->boolean('dibuka') && TahunAkademik::semesterAktif() !== null;

        return [
            'jenis' => ['required', Rule::in(['krs', 'nilai'])],
            'dibuka' => ['required', 'boolean'],
            'tanggal_mulai' => [Rule::requiredIf($wajibTanggal), 'nullable', 'date_format:' . self::FORMAT],
            'tanggal_selesai' => [Rule::requiredIf($wajibTanggal), 'nullable', 'date_format:' . self::FORMAT],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->filled('tanggal_mulai') || ! $this->filled('tanggal_selesai')) {
                    return;
                }

                $mulai = Carbon::createFromFormat(self::FORMAT, $this->input('tanggal_mulai'));
                $selesai = Carbon::createFromFormat(self::FORMAT, $this->input('tanggal_selesai'));

                if ($selesai->lte($mulai)) {
                    $validator->errors()->add('tanggal_selesai', 'Tanggal selesai harus lebih besar dari tanggal mulai.');

                    return;
                }

                $aktif = TahunAkademik::semesterAktif();

                if (! $aktif) {
                    return;
                }

                // Rentang semester aktif: dari awal hari mulai sampai akhir hari selesai.
                $awal = $aktif->tanggal_mulai->copy()->startOfDay();
                $akhir = $aktif->tanggal_selesai->copy()->endOfDay();
                $rentang = $awal->format('d/m/Y') . ' – ' . $akhir->format('d/m/Y');

                if ($mulai->lt($awal) || $mulai->gt($akhir)) {
                    $validator->errors()->add('tanggal_mulai', "Tanggal mulai harus berada dalam rentang semester aktif ({$rentang}).");
                }

                if ($selesai->lt($awal) || $selesai->gt($akhir)) {
                    $validator->errors()->add('tanggal_selesai', "Tanggal selesai harus berada dalam rentang semester aktif ({$rentang}).");
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.in' => 'Jenis periode tidak dikenali.',
            'dibuka.required' => 'Status periode wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi untuk membuka periode.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi untuk membuka periode.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai tidak valid.',
        ];
    }
}