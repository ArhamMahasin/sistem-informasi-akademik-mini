@extends('layouts.app')

@section('title', 'Edit Akun Pengguna')

@section('sidebar-menu')
    <div class="mb-3">
        <small class="text-secondary fw-semibold">MENU ADMIN</small>
    </div>

    <a href="{{ route('admin.dashboard') }}"
        class="btn {{ request()->routeIs('admin.dashboard') ? 'btn-primary' : 'btn-light' }} w-100 text-start mb-2">
        Dashboard
    </a>

    <a href="{{ route('admin.users.index') }}"
        class="btn {{ request()->routeIs('admin.users.*') ? 'btn-primary' : 'btn-light' }} w-100 text-start mb-2">
        Akun Pengguna
    </a>
@endsection

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Edit Akun Pengguna</h2>
        <p class="text-muted mb-0">
            Perbarui kredensial akun tanpa mengubah identitas akademik.
        </p>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="max-width: 640px;">
        <div class="card-body p-4">
            <form action="{{ route('admin.users.update', $user) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        value="{{ old('username', $user->username) }}"
                        class="form-control @error('username') is-invalid @enderror"
                        maxlength="255"
                        required
                    >

                    @error('username')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">
                        Email <span class="text-muted fw-normal">(opsional)</span>
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="{{ old('email', $user->email) }}"
                        class="form-control @error('email') is-invalid @enderror"
                    >

                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Peran Akun</label>
                    <input
                        type="text"
                        class="form-control"
                        value="{{ ucfirst($user->role) }}"
                        disabled
                    >
                    <small class="text-muted">
                        Peran akun tidak dapat diubah melalui halaman ini.
                    </small>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">
                        Password Baru
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Kosongkan jika tidak ingin mengubah password"
                    >

                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <small class="text-muted">Minimal 8 karakter jika diisi.</small>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.users.index') }}"
                       class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm border-start border-warning border-3" style="max-width: 640px;">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-1">Reset Password</h5>
            <p class="text-muted small mb-3">
                Gunakan bagian ini untuk menetapkan password baru secara langsung.
            </p>

            <form
                action="{{ route('admin.users.reset-password', $user) }}"
                method="POST"
            >
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label for="reset_password" class="form-label fw-semibold">
                        Password Baru
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="reset_password"
                        class="form-control @error('password', 'resetPassword') is-invalid @enderror"
                        minlength="8"
                        required
                    >

                    @error('password', 'resetPassword')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label fw-semibold">
                        Konfirmasi Password Baru
                    </label>

                    <input
                        type="password"
                        name="password_confirmation"
                        id="password_confirmation"
                        class="form-control"
                        minlength="8"
                        required
                    >
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-warning">
                        Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
