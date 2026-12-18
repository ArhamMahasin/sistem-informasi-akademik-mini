<?php

/*
|--------------------------------------------------------------------------
| Route Admin — Data Akademik (Anggota 3)
|--------------------------------------------------------------------------
| Program studi, angkatan, mata kuliah, kelas kuliah, dan jadwal kuliah.
| File ini dimuat dari routes/web.php.
*/

use App\Http\Controllers\Admin\AngkatanController;
use App\Http\Controllers\Admin\JadwalKuliahController;
use App\Http\Controllers\Admin\KelasKuliahController;
use App\Http\Controllers\Admin\MataKuliahController;
use App\Http\Controllers\Admin\ProgramStudiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::prefix('data-akademik')
            ->name('akademik.')
            ->group(function () {

                Route::resource('program-studi', ProgramStudiController::class)
                    ->except('show')
                    ->parameters(['program-studi' => 'programStudi']);

                Route::resource('angkatan', AngkatanController::class)
                    ->except('show')
                    ->parameters(['angkatan' => 'angkatan']);

                Route::resource('mata-kuliah', MataKuliahController::class)
                    ->except('show')
                    ->parameters(['mata-kuliah' => 'mataKuliah']);

                Route::post('kelas-kuliah/{kelasKuliah}/koreksi-nilai', [KelasKuliahController::class, 'koreksiNilai'])
                    ->name('kelas-kuliah.koreksi-nilai');

                Route::resource('kelas-kuliah', KelasKuliahController::class)
                    ->except('show')
                    ->parameters(['kelas-kuliah' => 'kelasKuliah']);

                Route::resource('jadwal-kuliah', JadwalKuliahController::class)
                    ->except('show')
                    ->parameters(['jadwal-kuliah' => 'jadwalKuliah']);
            });
    });