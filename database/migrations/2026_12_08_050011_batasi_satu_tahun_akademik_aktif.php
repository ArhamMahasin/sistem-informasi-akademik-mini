<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahun_akademik', function (Blueprint $table) {
            // Kolom bantu: bernilai 1 jika semester aktif, NULL jika tidak.
            // Unique di kolom ini = database menolak dua semester aktif sekaligus
            // (NULL boleh banyak, angka 1 hanya boleh satu).
            $table->unsignedTinyInteger('aktif_unik')
                ->nullable()
                ->virtualAs('CASE WHEN status_aktif = 1 THEN 1 ELSE NULL END')
                ->unique('tahun_akademik_satu_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('tahun_akademik', function (Blueprint $table) {
            $table->dropUnique('tahun_akademik_satu_aktif');
            $table->dropColumn('aktif_unik');
        });
    }
};