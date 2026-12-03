@extends('layouts.app')

@section('title', 'Mata Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Data Akademik', 'url' => route('admin.akademik.program-studi.index')],
        ['label' => 'Mata Kuliah'],
    ]" />

    <x-page-header
        title="Mata Kuliah"
        description="Kelola daftar mata kuliah beserta SKS dan semesternya."
    >
        <x-slot:actions>
            <a href="{{ route('admin.akademik.mata-kuliah.create') }}" class="btn btn-primary">
                + Tambah Mata Kuliah
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('admin.partials.akademik-nav')
    @include('admin.partials.akademik-flash')

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari kode atau nama mata kuliah">
        </div>
        <div class="col-md-3">
            <select name="program_studi_id" class="form-select">
                <option value="">Semua program studi</option>
                @foreach ($daftarProdi as $item)
                    <option value="{{ $item->id }}" @selected((string) $prodi === (string) $item->id)>{{ $item->nama_prodi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="semester" class="form-select">
                <option value="">Semua semester</option>
                @for ($i = 1; $i <= 8; $i++)
                    <option value="{{ $i }}" @selected((string) $semester === (string) $i)>Semester {{ $i }}</option>
                @endfor
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Terapkan</button>
            @if ($cari !== '' || filled($prodi) || filled($semester))
                <a href="{{ route('admin.akademik.mata-kuliah.index') }}" class="btn btn-light border">Reset</a>
            @endif
        </div>
    </form>

    @if ($mataKuliah->isEmpty())
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Mata Kuliah"
                description="Tambahkan mata kuliah atau ubah filter pencarian."
            />
        </div>
    @else
        <x-data-table>
            <x-slot:header>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Mata Kuliah</th>
                    <th>Program Studi</th>
                    <th class="text-center">Semester</th>
                    <th class="text-center">SKS</th>
                    <th class="text-center">Kelas</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </x-slot:header>

            @foreach ($mataKuliah as $item)
                <tr>
                    <td>{{ $mataKuliah->firstItem() + $loop->index }}</td>
                    <td class="fw-semibold">{{ $item->kode_mk }}</td>
                    <td>{{ $item->nama_mk }}</td>
                    <td>{{ $item->programStudi?->nama_prodi ?? '-' }}</td>
                    <td class="text-center">{{ $item->semester }}</td>
                    <td class="text-center">{{ $item->sks }}</td>
                    <td class="text-center">{{ $item->kelas_kuliah_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.akademik.mata-kuliah.edit', $item) }}" class="btn btn-sm btn-outline-primary">Ubah</a>

                        <form action="{{ route('admin.akademik.mata-kuliah.destroy', $item) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus mata kuliah {{ $item->nama_mk }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-data-table>

        <x-pagination :paginator="$mataKuliah" />
    @endif
@endsection
