<?php

/*
|--------------------------------------------------------------------------
| Route Admin — Pengaturan Akademik (Anggota 4)
|--------------------------------------------------------------------------
| Tahun akademik, semester aktif, periode KRS, periode perubahan nilai,
| kenaikan semester, dan laporan akademik.
| File ini dimuat dari routes/web.php.
*/

use App\Http\Controllers\Admin\KenaikanSemesterController;
use App\Http\Controllers\Admin\LaporanAkademikController;
use App\Http\Controllers\Admin\PeriodeAkademikController;
use App\Http\Controllers\Admin\TahunAkademikController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::prefix('pengaturan-akademik')
            ->name('pengaturan.')
            ->group(function () {

                // Tahun akademik dan semester aktif
                Route::resource('tahun-akademik', TahunAkademikController::class)
                    ->except('show')
                    ->parameters(['tahun-akademik' => 'tahunAkademik']);

                Route::patch('tahun-akademik/{tahunAkademik}/aktifkan', [TahunAkademikController::class, 'aktifkan'])
                    ->name('tahun-akademik.aktifkan');

                // Periode KRS dan periode perubahan nilai
                Route::get('periode', [PeriodeAkademikController::class, 'index'])
                    ->name('periode.index');

                Route::put('periode', [PeriodeAkademikController::class, 'update'])
                    ->name('periode.update');

                // Kenaikan semester mahasiswa
                Route::get('kenaikan-semester', [KenaikanSemesterController::class, 'index'])
                    ->name('kenaikan-semester.index');

                Route::post('kenaikan-semester', [KenaikanSemesterController::class, 'store'])
                    ->name('kenaikan-semester.store');
            });

        // Laporan akademik
        Route::get('laporan', [LaporanAkademikController::class, 'index'])
            ->name('laporan.index');
    });
