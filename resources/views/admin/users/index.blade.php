@extends('layouts.app')

@section('title', 'Akun Pengguna')

@section('content')
<div class="container-fluid px-0">
    <x-page-header
        title="Akun Pengguna"
        description="Kelola akun dan kredensial pengguna sistem."
    >
        <x-slot:actions>
            <a href="{{ route('admin.users.profile') }}" class="btn btn-outline-secondary">
                Profil Saya
            </a>

            <details class="position-relative">
                <summary class="btn btn-primary">+ Tambah Pengguna</summary>
                <div class="list-group position-absolute end-0 mt-1 shadow" style="z-index: 10; min-width: 12rem;">
                    <a class="list-group-item list-group-item-action" href="{{ route('admin.mahasiswa.create') }}">Mahasiswa</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('admin.dosen.create') }}">Dosen</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('admin.users.create') }}">Admin</a>
                </div>
            </details>
        </x-slot:actions>
    </x-page-header>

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

    @if(session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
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
                                    href="{{ $identitas ? route("admin.{$user->role}.edit", $identitas->id) : route('admin.users.edit', $user) }}"
                                    class="btn btn-sm btn-warning"
                                >
                                    Edit
                                </a>

                                <form
                                    action="{{ $identitas ? route("admin.{$user->role}.destroy", $identitas->id) : route('admin.users.destroy', $user) }}"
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