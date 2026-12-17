<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    /**
     * Memproses login menggunakan username dan password.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Batasi percobaan login: maksimal 5 kali per menit untuk kombinasi username + IP.
        $kunci = Str::lower($credentials['username']).'|'.$request->ip();

        // Batas tambahan per IP: mencegah satu password dicoba ke banyak akun.
        $kunciIp = 'login-ip|'.$request->ip();
        $kenaIp = RateLimiter::tooManyAttempts($kunciIp, 30);

        if ($kenaIp || RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kenaIp ? $kunciIp : $kunci);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.",
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($kunci, 60);
            RateLimiter::hit($kunciIp, 60);

            throw ValidationException::withMessages([
                'username' => 'Username atau password yang dimasukkan salah.',
            ]);
        }

        RateLimiter::clear($kunci);

        $request->session()->regenerate();

        return $this->redirectByRole(Auth::user()->role);
    }

    /**
     * Mengarahkan pengguna berdasarkan role.
     */
    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'dosen' => redirect()->route('dosen.dashboard'),
            'mahasiswa' => redirect()->route('mahasiswa.dashboard'),
            default => abort(403, 'Role pengguna tidak dikenali.'),
        };
    }

    /**
     * Memproses logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda berhasil logout.');
    }
}