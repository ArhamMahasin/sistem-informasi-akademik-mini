@extends('layouts.app')

@section('title', 'Akun Pengguna')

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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Akun Pengguna</h2>
            <p class="text-muted mb-0">Kelola akun dan kredensial pengguna sistem.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.users.profile') }}" class="btn btn-outline-secondary">
                Profil Saya
            </a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Akun Admin
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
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

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2">
                <div class="col-md-6">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        class="form-control"
                        placeholder="Cari username atau email..."
                    >
                </div>

                <div class="col-md-4">
                    <select name="role" class="form-select">
                        <option value="">Semua Peran</option>
                        <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                        <option value="dosen" @selected(request('role') === 'dosen')>Dosen</option>
                        <option value="mahasiswa" @selected(request('role') === 'mahasiswa')>Mahasiswa</option>
                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-secondary">
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>NIM / NIDN</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Data Terhubung</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($users as $index => $user)
                        @php
                            $identitas = $user->mahasiswa ?? $user->dosen;
                            $nomorIdentitas = $user->mahasiswa?->nim ?? $user->dosen?->nidn;
                            $nama = $user->mahasiswa?->nama ?? $user->dosen?->nama;
                        @endphp

                        <tr>
                            <td>{{ $users->firstItem() + $index }}</td>

                            <td class="fw-semibold">
                                {{ $user->username }}
                            </td>

                            <td>{{ $nomorIdentitas ?? '-' }}</td>

                            <td>{{ $nama ?? ($user->role === 'admin' ? 'Administrator' : '-') }}</td>

                            <td>{{ $user->email ?? '-' }}</td>

                            <td>
                                @if($user->role === 'admin')
                                    <span class="badge bg-primary">Admin</span>
                                @elseif($user->role === 'dosen')
                                    <span class="badge bg-info text-dark">Dosen</span>
                                @else
                                    <span class="badge bg-success">Mahasiswa</span>
                                @endif
                            </td>

                            <td>
                                @if($user->mahasiswa)
                                    <span class="badge bg-success">Data Mahasiswa</span>
                                @elseif($user->dosen)
                                    <span class="badge bg-info text-dark">Data Dosen</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            <td class="text-end text-nowrap">
                                <a
                                    href="{{ route('admin.users.edit', $user) }}"
                                    class="btn btn-sm btn-warning"
                                >
                                    Edit
                                </a>

                                <form
                                    action="{{ route('admin.users.destroy', $user) }}"
                                    method="POST"
                                    class="d-inline"
                                    onsubmit="return confirm('Yakin ingin menghapus akun ini?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-sm btn-danger">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Belum ada data pengguna.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $users->links() }}
    </div>
</div>
@endsection
