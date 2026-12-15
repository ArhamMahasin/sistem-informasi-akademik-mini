@extends('layouts.app')

@section('title', 'Angkatan')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Data Akademik', 'url' => route('admin.akademik.program-studi.index')],
        ['label' => 'Angkatan'],
    ]" />

    <x-page-header
        title="Angkatan"
        description="Kelola daftar tahun angkatan mahasiswa."
    >
        <x-slot:actions>
            <a href="{{ route('admin.akademik.angkatan.create') }}" class="btn btn-primary">
                + Tambah Angkatan
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('admin.partials.akademik-nav')
    @include('admin.partials.akademik-flash')

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-8">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari tahun angkatan, contoh 2024">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Terapkan</button>
            @if ($cari !== '')
                <a href="{{ route('admin.akademik.angkatan.index') }}" class="btn btn-light border">Reset</a>
            @endif
        </div>
    </form>

    @if ($angkatan->isEmpty())
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Angkatan"
                description="Tambahkan tahun angkatan pertama."
            />
        </div>
    @else
        <x-data-table>
            <x-slot:header>
                <tr>
                    <th>No</th>
                    <th>Tahun Angkatan</th>
                    <th class="text-center">Jumlah Mahasiswa</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </x-slot:header>

            @foreach ($angkatan as $item)
                <tr>
                    <td>{{ $angkatan->firstItem() + $loop->index }}</td>
                    <td class="fw-semibold">{{ $item->tahun }}</td>
                    <td class="text-center">{{ $item->mahasiswa_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.akademik.angkatan.edit', $item) }}" class="btn btn-sm btn-outline-primary">Ubah</a>

                        <form action="{{ route('admin.akademik.angkatan.destroy', $item) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus angkatan {{ $item->tahun }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-data-table>

        <x-pagination :paginator="$angkatan" />
    @endif
@endsection
