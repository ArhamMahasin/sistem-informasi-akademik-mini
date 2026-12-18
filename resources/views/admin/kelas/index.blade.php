@extends('layouts.app')

@section('title', 'Kelas Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Data Akademik', 'url' => route('admin.akademik.program-studi.index')],
        ['label' => 'Kelas Kuliah'],
    ]" />

    <x-page-header
        title="Kelas Kuliah"
        description="Kelola penawaran kelas mata kuliah pada setiap tahun akademik."
    >
        <x-slot:actions>
            <a href="{{ route('admin.akademik.kelas-kuliah.create') }}" class="btn btn-primary">
                + Tambah Kelas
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
            <select name="tahun_akademik_id" class="form-select">
                <option value="">Semua tahun akademik</option>
                @foreach ($daftarTahunAkademik as $item)
                    <option value="{{ $item->id }}" @selected((string) $tahun === (string) $item->id)>
                        {{ $item->tahun_akademik }} {{ $item->semester }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="nama_kelas" class="form-select">
                <option value="">Semua kelas</option>
                @foreach (['A', 'B', 'C', 'D'] as $huruf)
                    <option value="{{ $huruf }}" @selected($namaKelas === $huruf)>Kelas {{ $huruf }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Terapkan</button>
            @if ($cari !== '' || filled($tahun) || filled($namaKelas))
                <a href="{{ route('admin.akademik.kelas-kuliah.index') }}" class="btn btn-light border">Reset</a>
            @endif
        </div>
    </form>

    @if ($kelasKuliah->isEmpty())
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Kelas Kuliah"
                description="Tambahkan kelas atau ubah filter pencarian."
            />
        </div>
    @else
        <x-data-table>
            <x-slot:header>
                <tr>
                    <th>No</th>
                    <th>Mata Kuliah</th>
                    <th>Tahun Akademik</th>
                    <th class="text-center">Kelas</th>
                    <th class="text-center">Terisi</th>
                    <th class="text-center">Jadwal</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </x-slot:header>

            @foreach ($kelasKuliah as $item)
                <tr>
                    <td>{{ $kelasKuliah->firstItem() + $loop->index }}</td>
                    <td>
                        <div class="fw-semibold">{{ $item->mataKuliah->nama_mk }}</div>
                        <small class="text-muted">{{ $item->mataKuliah->kode_mk }} · {{ $item->mataKuliah->sks }} SKS · Semester {{ $item->mataKuliah->semester }}</small>
                    </td>
                    <td>{{ $item->tahunAkademik->tahun_akademik }} {{ $item->tahunAkademik->semester }}</td>
                    <td class="text-center fw-semibold">{{ $item->nama_kelas }}</td>
                    <td class="text-center">{{ $item->tersimpan_count }} tersimpan, {{ $item->draf_count }} draf / {{ $item->kapasitas }}</td>
                    <td class="text-center">{{ $item->jadwal_kuliah_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.akademik.jadwal-kuliah.create', ['kelas_kuliah_id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary">+ Jadwal</a>
                        <a href="{{ route('admin.akademik.kelas-kuliah.edit', $item) }}" class="btn btn-sm btn-outline-primary">Ubah</a>

                        @if ($item->tersimpan_count > 0)
                            <form action="{{ route('admin.akademik.kelas-kuliah.koreksi-nilai', $item) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="buka" value="{{ $item->koreksiNilaiDibuka() ? 0 : 1 }}">
                                <button type="submit" class="btn btn-sm btn-outline-warning">
                                    {{ $item->koreksiNilaiDibuka() ? 'Tutup Koreksi Nilai' : 'Buka Koreksi Nilai' }}
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('admin.akademik.kelas-kuliah.destroy', $item) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus kelas {{ $item->nama_kelas }} untuk {{ $item->mataKuliah->nama_mk }}? Jadwal kelas ini ikut terhapus.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-data-table>

        <x-pagination :paginator="$kelasKuliah" />
    @endif
@endsection