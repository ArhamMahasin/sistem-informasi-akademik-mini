<?php

namespace App\Http\Requests\Admin;

use App\Models\JadwalKuliah;
use App\Models\KelasKuliah;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class JadwalKuliahRequest extends FormRequest
{
    public const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ruangan' => trim((string) $this->input('ruangan')),
        ]);
    }

    public function rules(): array
    {
        return [
            'kelas_kuliah_id' => ['required', 'integer', Rule::exists('kelas_kuliah', 'id')],
            'dosen_id' => ['required', 'integer', Rule::exists('dosen', 'id')],
            'hari' => ['required', Rule::in(self::HARI)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruangan' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * Pemeriksaan jadwal bentrok.
     *
     * Dua jadwal bentrok bila berada pada tahun akademik dan hari yang sama,
     * jamnya beririsan, dan (kelasnya sama, ruangannya sama, atau dosennya sama).
     * Jadwal berurutan (selesai 10:00, mulai 10:00) tidak dianggap bentrok.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $kelas = KelasKuliah::find($this->integer('kelas_kuliah_id'));

            if (!$kelas) {
                return;
            }

            $mulai = Carbon::createFromFormat('H:i', $this->input('jam_mulai'))->format('H:i:s');
            $selesai = Carbon::createFromFormat('H:i', $this->input('jam_selesai'))->format('H:i:s');
            $ruangan = mb_strtolower($this->input('ruangan'));
            $dosenId = $this->integer('dosen_id');
            $kelasId = (int) $kelas->id;
            $self = $this->route('jadwalKuliah')?->id;

            $beririsan = JadwalKuliah::query()
                ->with(['kelasKuliah.mataKuliah'])
                ->where('hari', $this->input('hari'))
                ->where('jam_mulai', '<', $selesai)
                ->where('jam_selesai', '>', $mulai)
                ->whereHas('kelasKuliah', fn ($q) => $q->where('tahun_akademik_id', $kelas->tahun_akademik_id))
                ->when($self, fn ($q) => $q->where('id', '!=', $self))
                ->get();

            // Jadwal baru tidak boleh bentrok dengan kelas lain milik mahasiswa terdaftar.
            $bentrokMahasiswa = JadwalKuliah::query()
                ->where('hari', $this->input('hari'))
                ->where('jam_mulai', '<', $selesai)
                ->where('jam_selesai', '>', $mulai)
                ->where('kelas_kuliah_id', '!=', $kelasId)
                ->whereHas('kelasKuliah.detailKrs.krs.detailKrs', fn ($q) => $q->where('kelas_kuliah_id', $kelasId))
                ->exists();

            if ($bentrokMahasiswa) {
                $validator->errors()->add('jam_mulai', 'Jadwal ini bentrok dengan kelas lain di KRS mahasiswa yang terdaftar.');
            }

            foreach ($beririsan as $lain) {
                $keterangan = sprintf(
                    '%s kelas %s (%s–%s, %s)',
                    $lain->kelasKuliah->mataKuliah->nama_mk,
                    $lain->kelasKuliah->nama_kelas,
                    substr($lain->jam_mulai, 0, 5),
                    substr($lain->jam_selesai, 0, 5),
                    $lain->ruangan,
                );

                if ((int) $lain->kelas_kuliah_id === $kelasId) {
                    $validator->errors()->add('jam_mulai', "Kelas ini sudah memiliki jadwal pada jam tersebut: {$keterangan}.");
                }

                if (mb_strtolower($lain->ruangan) === $ruangan) {
                    $validator->errors()->add('ruangan', "Ruangan sudah dipakai pada jam tersebut oleh {$keterangan}.");
                }

                if ((int) $lain->dosen_id === $dosenId) {
                    $validator->errors()->add('dosen_id', "Dosen sudah mengajar pada jam tersebut: {$keterangan}.");
                }
            }
        }];
    }

    /**
     * Jam disimpan lengkap (JJ:MM:00) agar perbandingan waktu konsisten.
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        $data['jam_mulai'] .= ':00';
        $data['jam_selesai'] .= ':00';

        return $key === null ? $data : data_get($data, $key, $default);
    }

    public function attributes(): array
    {
        return [
            'kelas_kuliah_id' => 'kelas kuliah',
            'dosen_id' => 'dosen pengampu',
            'hari' => 'hari',
            'jam_mulai' => 'jam mulai',
            'jam_selesai' => 'jam selesai',
            'ruangan' => 'ruangan',
        ];
    }

    public function messages(): array
    {
        return [
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'jam_mulai.date_format' => 'Format jam mulai harus JJ:MM.',
            'jam_selesai.date_format' => 'Format jam selesai harus JJ:MM.',
        ];
    }
}