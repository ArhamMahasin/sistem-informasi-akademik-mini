<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class RiwayatStatusMahasiswa extends Model
{
    protected $table = 'riwayat_status_mahasiswa';

    protected $fillable = [
        'mahasiswa_id',
        'status_lama',
        'status_baru',
        'tanggal_efektif',
    ];

    /**
     * ID mahasiswa yang berstatus Aktif pada tanggal tertentu, berdasarkan riwayat
     * (bukan status terkini). Dipakai laporan akademik di tahap 2.
     */
    public static function mahasiswaAktifPada(CarbonInterface $tanggal): Builder
    {
        $tgl = $tanggal->toDateString();

        return DB::table('riwayat_status_mahasiswa as r')
            ->where('r.status_baru', 'Aktif')
            ->where('r.tanggal_efektif', '<=', $tgl)
            // Ambil hanya baris TERBARU per mahasiswa (sampai tanggal itu)
            ->whereNotExists(function ($q) use ($tgl) {
                $q->selectRaw('1')
                    ->from('riwayat_status_mahasiswa as r2')
                    ->whereColumn('r2.mahasiswa_id', 'r.mahasiswa_id')
                    ->where('r2.tanggal_efektif', '<=', $tgl)
                    ->where(function ($w) {
                        $w->whereColumn('r2.tanggal_efektif', '>', 'r.tanggal_efektif')
                            ->orWhere(function ($x) {
                                $x->whereColumn('r2.tanggal_efektif', '=', 'r.tanggal_efektif')
                                    ->whereColumn('r2.id', '>', 'r.id');
                            });
                    });
            })
            ->select('r.mahasiswa_id');
    }
}