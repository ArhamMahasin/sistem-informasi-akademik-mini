@extends('layouts.app')

@section('title', 'Program Studi')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Data Akademik', 'url' => route('admin.akademik.program-studi.index')],
        ['label' => 'Program Studi'],
    ]" />

    <x-page-header
        title="Program Studi"
        description="Kelola daftar program studi yang tersedia di kampus."
    >
        <x-slot:actions>
            <a href="{{ route('admin.akademik.program-studi.create') }}" class="btn btn-primary">
                + Tambah Program Studi
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('admin.partials.akademik-nav')
    @include('admin.partials.akademik-flash')

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-8">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari kode atau nama program studi">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Terapkan</button>
            @if ($cari !== '')
                <a href="{{ route('admin.akademik.program-studi.index') }}" class="btn btn-light border">Reset</a>
            @endif
        </div>
    </form>

    @if ($programStudi->isEmpty())
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Program Studi"
                description="Tambahkan program studi pertama untuk mulai mengelola data akademik."
            />
        </div>
    @else
        <x-data-table>
            <x-slot:header>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Program Studi</th>
                    <th class="text-center">Mahasiswa</th>
                    <th class="text-center">Dosen</th>
                    <th class="text-center">Mata Kuliah</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </x-slot:header>

            @foreach ($programStudi as $item)
                <tr>
                    <td>{{ $programStudi->firstItem() + $loop->index }}</td>
                    <td class="fw-semibold">{{ $item->kode_prodi }}</td>
                    <td>{{ $item->nama_prodi }}</td>
                    <td class="text-center">{{ $item->mahasiswa_count }}</td>
                    <td class="text-center">{{ $item->dosen_count }}</td>
                    <td class="text-center">{{ $item->mata_kuliah_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.akademik.program-studi.edit', $item) }}" class="btn btn-sm btn-outline-primary">Ubah</a>

                        <form action="{{ route('admin.akademik.program-studi.destroy', $item) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus program studi {{ $item->nama_prodi }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-data-table>

        <x-pagination :paginator="$programStudi" />
    @endif
@endsection
