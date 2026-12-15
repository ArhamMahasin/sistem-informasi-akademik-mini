@extends('layouts.app')

@section('title', 'Dashboard Admin')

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
    <div class="mb-4">
        <h2 class="fw-bold">Dashboard Admin</h2>
        <p class="text-muted">Selamat datang di Sistem Informasi Akademik Mini.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-semibold">Halaman Admin</h5>
            <p class="text-muted mb-0">
                Dashboard sementara Admin. Fitur pengelolaan data akademik
                akan dikembangkan pada modul Admin.
            </p>
        </div>
    </div>
@endsection
