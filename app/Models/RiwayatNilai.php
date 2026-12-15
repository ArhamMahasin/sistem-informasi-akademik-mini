<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RiwayatNilai extends Model
{
    protected $table = 'riwayat_nilai';

    protected $fillable = [
        'nilai_id',
        'dosen_id',

        // Snapshot identitas saat perubahan nilai.
        'nim',
        'nama_mahasiswa',
        'kode_mk',
        'nama_mk',
        'nama_kelas',
        'tahun_akademik',
        'semester',

        'nilai_kehadiran_lama',
        'nilai_kehadiran_baru',

        'nilai_tugas_lama',
        'nilai_tugas_baru',

        'nilai_uts_lama',
        'nilai_uts_baru',

        'nilai_uas_lama',
        'nilai_uas_baru',

        'nilai_praktikum_lama',
        'nilai_praktikum_baru',

        'nilai_akhir_lama',
        'nilai_akhir_baru',

        'nilai_huruf_lama',
        'nilai_huruf_baru',

        'bobot_lama',
        'bobot_baru',
    ];

    protected function casts(): array
    {
        return [
            'nilai_kehadiran_lama' => 'decimal:2',
            'nilai_kehadiran_baru' => 'decimal:2',
            'nilai_tugas_lama' => 'decimal:2',
            'nilai_tugas_baru' => 'decimal:2',
            'nilai_uts_lama' => 'decimal:2',
            'nilai_uts_baru' => 'decimal:2',
            'nilai_uas_lama' => 'decimal:2',
            'nilai_uas_baru' => 'decimal:2',
            'nilai_praktikum_lama' => 'decimal:2',
            'nilai_praktikum_baru' => 'decimal:2',
            'nilai_akhir_lama' => 'decimal:2',
            'nilai_akhir_baru' => 'decimal:2',
            'bobot_lama' => 'decimal:2',
            'bobot_baru' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'Riwayat nilai tidak boleh diubah.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'Riwayat nilai tidak boleh dihapus.'
            );
        });
    }

    public function nilai(): BelongsTo
    {
        return $this->belongsTo(Nilai::class, 'nilai_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }
}
