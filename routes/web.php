<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dosen\DosenController;
use App\Http\Controllers\Mahasiswa\AkademikController;

// Landing Page
Route::get('/', function () {
    return view('landing.index');
});

// UI Showcase
Route::get('/ui-showcase', function () {
    return view('showcase.design-system');
});

// Master Layout Test
Route::get('/layout-test', function () {
    return view('showcase.layout-test');
});

// Components Showcase
Route::get('/components-test', function (Request $request) {

    // Data ilustrasi untuk pengujian pagination
    $items = collect(range(1, 30))
        ->map(fn ($number) => ['id' => $number])
        ->all();

    $page = LengthAwarePaginator::resolveCurrentPage();
    $perPage = 10;

    $paginator = new LengthAwarePaginator(
        array_slice($items, ($page - 1) * $perPage, $perPage),
        count($items),
        $perPage,
        $page,
        [
            'path' => $request->url(),
            'query' => $request->query(),
        ]
    );

    return view('showcase.components', compact('paginator'));
});

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Admin Dashboard
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])
            ->name('dashboard');
    });

// Dosen Dashboard
Route::middleware(['auth', 'role:dosen'])
    ->prefix('dosen')
    ->name('dosen.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'dosen'])
            ->name('dashboard');

        Route::get('/kelas', [DosenController::class, 'kelas'])
            ->name('kelas.index');

        Route::get('/jadwal', [DosenController::class, 'jadwal'])
            ->name('jadwal.index');

        Route::get('/kelas/{kelas}/mahasiswa', [DosenController::class, 'mahasiswa'])
            ->name('kelas.mahasiswa');

        Route::get('/kelas/{kelas}/nilai', [DosenController::class, 'nilai'])
            ->name('kelas.nilai');

        Route::post('/kelas/{kelas}/nilai', [DosenController::class, 'simpanNilai'])
            ->name('kelas.nilai.simpan');

        Route::get('/rekap-nilai', [DosenController::class, 'rekap'])
            ->name('rekap.index');

        Route::get('/kelas/{kelas}/rekap-nilai', [DosenController::class, 'rekapKelas'])
            ->name('rekap.kelas');

        Route::get('/riwayat-nilai', [DosenController::class, 'riwayat'])
            ->name('riwayat.index');
    });

// Mahasiswa Dashboard
Route::middleware(['auth', 'role:mahasiswa'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'mahasiswa'])
            ->name('dashboard');

        Route::get('/akademik', [AkademikController::class, 'index'])
            ->name('akademik.index');
    });

// Admin — Data Akademik
require __DIR__.'/admin-akademik.php';
