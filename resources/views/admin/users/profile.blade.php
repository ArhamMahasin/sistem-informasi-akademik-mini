@extends('layouts.app')

@section('title', 'Profil Pengguna')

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
        <h2 class="fw-bold mb-1">Profil Pengguna</h2>
        <p class="text-muted mb-0">
            Kelola informasi akun dan kredensial login.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-3" style="max-width: 640px;">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Informasi Akun</h5>

            <div class="mb-3">
                <div class="text-muted small">Username</div>
                <div class="fw-semibold">{{ $user->username }}</div>
            </div>

            <div class="mb-0">
                <div class="text-muted small">Peran</div>
                <span class="badge bg-primary text-uppercase">
                    {{ $user->role }}
                </span>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="max-width: 640px;">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Ubah Kredensial</h5>

            <form action="{{ route('admin.users.profile.update') }}"
                  method="POST">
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

                <div class="mb-4">
                    <label for="current_password" class="form-label fw-semibold">
                        Password Lama (wajib jika mengganti password)
                    </label>
                    <input type="password" name="current_password" id="current_password"
                        class="form-control @error('current_password') is-invalid @enderror">
                    @error('current_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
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

                    <small class="text-muted">
                        Minimal 8 karakter jika ingin mengganti password.
                    </small>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.users.index') }}"
                       class="btn btn-outline-secondary">
                        Kembali
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Simpan Profil
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection