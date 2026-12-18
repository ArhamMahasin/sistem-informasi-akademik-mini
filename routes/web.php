<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AkunAkademikController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dosen\DosenController;
use App\Http\Controllers\Mahasiswa\AkademikController;
use App\Http\Controllers\Mahasiswa\JadwalKuliahController;
use App\Http\Controllers\Mahasiswa\KrsController;
use App\Http\Controllers\Mahasiswa\RiwayatNilaiController;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

// Landing Page.
// Pengguna yang sudah login diarahkan ke dashboard sesuai role.
Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'dosen' => redirect()->route('dosen.dashboard'),
            'mahasiswa' => redirect()->route('mahasiswa.dashboard'),
            default => abort(403),
        };
    }

    return view('landing.index');
});

// Halaman pengembangan (UI showcase, layout test, components test).
// Hanya aktif di lingkungan local/testing agar tidak terbuka untuk publik di produksi.
if (app()->environment(['local', 'testing'])) {
    // UI Showcase.
    Route::get('/ui-showcase', function () {
        return view('showcase.design-system');
    });

    // Master Layout Test.
    Route::get('/layout-test', function () {
        return view('showcase.layout-test');
    });

    // Components Showcase.
    Route::get('/components-test', function (Request $request) {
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
}

// Autentikasi.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
});

// Logout.
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Dashboard dan Manajemen Admin.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])
            ->name('dashboard');

        // Profil akun yang sedang login.
        Route::get('/users/profile', [UserController::class, 'profile'])
            ->name('users.profile');

        Route::put('/users/profile', [UserController::class, 'updateProfile'])
            ->name('users.profile.update');

        // Data mahasiswa dan dosen.
        foreach (['mahasiswa', 'dosen'] as $jenis) {
            Route::resource($jenis, AkunAkademikController::class)
                ->except(['index', 'show'])
                ->parameters([$jenis => 'id']);
        }

        // Manajemen akun pengguna.
        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password');
    });

// Dashboard dan Modul Dosen.
Route::prefix('dosen')
    ->name('dosen.')
    ->middleware(['auth', 'role:dosen'])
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

// Dashboard dan Modul Akademik Mahasiswa.
Route::prefix('mahasiswa')
    ->name('mahasiswa.')
    ->middleware(['auth', 'role:mahasiswa'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'mahasiswa'])
            ->name('dashboard');

        Route::get('/akademik', [AkademikController::class, 'index'])
            ->name('akademik.index');

        // Jadwal Kuliah dan Riwayat Nilai (halaman khusus).
        Route::get('/jadwal-kuliah', [JadwalKuliahController::class, 'index'])
            ->name('jadwal.index');

        Route::get('/riwayat-nilai', [RiwayatNilaiController::class, 'index'])
            ->name('riwayat-nilai.index');

        // Kartu Rencana Studi (KRS).
        Route::get('/krs', [KrsController::class, 'index'])
            ->name('krs.index');

        Route::post('/krs/tambah', [KrsController::class, 'tambah'])
            ->name('krs.tambah');

        Route::delete('/krs/{detailKrs}', [KrsController::class, 'hapus'])
            ->name('krs.hapus');

        Route::post('/krs/simpan', [KrsController::class, 'simpan'])
            ->name('krs.simpan');
    });

// Admin — Data Akademik.
require __DIR__.'/admin-akademik.php';

// Admin — Pengaturan Akademik (Anggota 4)
require __DIR__.'/admin-pengaturan.php';