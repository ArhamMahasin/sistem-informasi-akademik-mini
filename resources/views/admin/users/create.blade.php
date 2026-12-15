@extends('layouts.app')

@section('title', 'Tambah Akun Admin')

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
        <h2 class="fw-bold mb-1">Tambah Akun Admin</h2>
        <p class="text-muted mb-0">
            Buat akun login baru untuk administrator sistem.
        </p>
    </div>

    <div class="card border-0 shadow-sm" style="max-width: 640px;">
        <div class="card-body p-4">
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        value="{{ old('username') }}"
                        class="form-control @error('username') is-invalid @enderror"
                        placeholder="Masukkan username"
                        maxlength="255"
                        required
                        autofocus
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
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="Masukkan alamat email"
                    >

                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Minimal 8 karakter"
                        required
                    >

                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="alert alert-info">
                    <small>
                        Akun yang dibuat melalui halaman ini otomatis memiliki
                        peran <strong>Admin</strong>. Akun Dosen dan Mahasiswa
                        dibuat melalui menu data akademik masing-masing.
                    </small>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.users.index') }}"
                       class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
