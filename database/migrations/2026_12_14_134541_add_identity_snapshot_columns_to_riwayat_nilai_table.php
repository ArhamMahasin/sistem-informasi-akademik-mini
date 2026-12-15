<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->string('nim', 20)->nullable()->after('dosen_id');
            $table->string('nama_mahasiswa', 100)->nullable()->after('nim');
            $table->string('kode_mk', 20)->nullable()->after('nama_mahasiswa');
            $table->string('nama_mk', 150)->nullable()->after('kode_mk');

            $table->enum('nama_kelas', ['A', 'B', 'C', 'D'])
                ->nullable()
                ->after('nama_mk');

            $table->string('tahun_akademik', 9)->nullable()->after('nama_kelas');

            $table->enum('semester', ['Ganjil', 'Genap'])
                ->nullable()
                ->after('tahun_akademik');
        });

        DB::table('riwayat_nilai as rn')
            ->join('nilai as n', 'n.id', '=', 'rn.nilai_id')
            ->join('detail_krs as dk', 'dk.id', '=', 'n.detail_krs_id')
            ->join('krs as k', 'k.id', '=', 'dk.krs_id')
            ->join('mahasiswa as m', 'm.id', '=', 'k.mahasiswa_id')
            ->join('kelas_kuliah as kk', 'kk.id', '=', 'dk.kelas_kuliah_id')
            ->join('mata_kuliah as mk', 'mk.id', '=', 'kk.mata_kuliah_id')
            ->join('tahun_akademik as ta', 'ta.id', '=', 'kk.tahun_akademik_id')
            ->select([
                'rn.id as id',
                'm.nim',
                'm.nama as nama_mahasiswa',
                'mk.kode_mk',
                'mk.nama_mk',
                'kk.nama_kelas',
                'ta.tahun_akademik',
                'ta.semester',
            ])
            ->orderBy('rn.id')
            ->chunk(100, function ($riwayat) {
                foreach ($riwayat as $item) {
                    DB::table('riwayat_nilai')
                        ->where('id', $item->id)
                        ->update([
                            'nim' => $item->nim,
                            'nama_mahasiswa' => $item->nama_mahasiswa,
                            'kode_mk' => $item->kode_mk,
                            'nama_mk' => $item->nama_mk,
                            'nama_kelas' => $item->nama_kelas,
                            'tahun_akademik' => $item->tahun_akademik,
                            'semester' => $item->semester,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->dropColumn([
                'nim',
                'nama_mahasiswa',
                'kode_mk',
                'nama_mk',
                'nama_kelas',
                'tahun_akademik',
                'semester',
            ]);
        });
    }
};
