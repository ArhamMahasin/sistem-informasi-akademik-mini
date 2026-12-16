<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class TahunAkademik extends Model
{
    protected $table = 'tahun_akademik';

    protected $fillable = [
        'tahun_akademik',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_aktif',
        'krs_dibuka',
        'tanggal_mulai_krs',
        'tanggal_selesai_krs',
        'nilai_dibuka',
        'tanggal_mulai_nilai',
        'tanggal_selesai_nilai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'status_aktif' => 'boolean',
            'krs_dibuka' => 'boolean',
            'tanggal_mulai_krs' => 'datetime',
            'tanggal_selesai_krs' => 'datetime',
            'nilai_dibuka' => 'boolean',
            'tanggal_mulai_nilai' => 'datetime',
            'tanggal_selesai_nilai' => 'datetime',
        ];
    }

    public function kelasKuliah(): HasMany
    {
        return $this->hasMany(KelasKuliah::class, 'tahun_akademik_id');
    }

    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class, 'tahun_akademik_id');
    }

    /**
     * Hanya tahun akademik yang sedang aktif.
     * Contoh: TahunAkademik::aktif()->first()
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    /**
     * Mengambil tahun akademik yang sedang aktif (atau null).
     */
    public static function semesterAktif(): ?self
    {
        return static::aktif()->first();
    }

    /**
     * Label lengkap, contoh: "2026/2027 Ganjil".
     */
    public function getLabelAttribute(): string
    {
        return $this->tahun_akademik.' '.$this->semester;
    }

    /**
     * Apakah mahasiswa boleh mengisi/mengubah KRS saat ini.
     * Dipakai modul KRS (Anggota 6).
     */
    public function krsSedangDibuka(): bool
    {
        return $this->status_aktif
            && $this->krs_dibuka
            && $this->dalamRentang($this->tanggal_mulai_krs, $this->tanggal_selesai_krs);
    }

    /**
     * Apakah dosen boleh menginput/mengubah nilai saat ini.
     * Dipakai modul Dosen (Anggota 5).
     */
    public function nilaiSedangDibuka(): bool
    {
        return $this->status_aktif
            && $this->nilai_dibuka
            && $this->dalamRentang($this->tanggal_mulai_nilai, $this->tanggal_selesai_nilai);
    }

    /**
     * Periode hanya dianggap terbuka jika kedua tanggal terisi, berada di dalam
     * rentang semester, dan waktu sekarang berada di antaranya.
     */
    private function dalamRentang(?Carbon $mulai, ?Carbon $selesai): bool
    {
        if (! $mulai || ! $selesai) {
            return false;
        }

        $awalSemester = $this->tanggal_mulai->copy()->startOfDay();
        $akhirSemester = $this->tanggal_selesai->copy()->endOfDay();

        if ($mulai->lt($awalSemester) || $selesai->gt($akhirSemester)) {
            return false;
        }

        return now()->between($mulai, $selesai);
    }}
