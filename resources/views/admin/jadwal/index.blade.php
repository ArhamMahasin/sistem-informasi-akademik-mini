@extends('layouts.app')

@section('title', 'Jadwal Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Data Akademik', 'url' => route('admin.akademik.program-studi.index')],
        ['label' => 'Jadwal Kuliah'],
    ]" />

    <x-page-header
        title="Jadwal Kuliah"
        description="Atur hari, jam, ruangan, dan dosen pengampu untuk setiap kelas."
    >
        <x-slot:actions>
            <a href="{{ route('admin.akademik.jadwal-kuliah.create') }}" class="btn btn-primary">
                + Tambah Jadwal
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('admin.partials.akademik-nav')
    @include('admin.partials.akademik-flash')

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari mata kuliah, dosen, atau ruangan">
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
            <select name="hari" class="form-select">
                <option value="">Semua hari</option>
                @foreach ($daftarHari as $nama)
                    <option value="{{ $nama }}" @selected($hari === $nama)>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Terapkan</button>
            @if ($cari !== '' || filled($tahun) || filled($hari))
                <a href="{{ route('admin.akademik.jadwal-kuliah.index') }}" class="btn btn-light border">Reset</a>
            @endif
        </div>
    </form>

    @if ($jadwal->isEmpty())
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Jadwal"
                description="Tambahkan jadwal untuk kelas yang sudah dibuat, atau ubah filter pencarian."
            />
        </div>
    @else
        <x-data-table>
            <x-slot:header>
                <tr>
                    <th>No</th>
                    <th>Hari</th>
                    <th>Jam</th>
                    <th>Mata Kuliah</th>
                    <th>Dosen</th>
                    <th>Ruangan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </x-slot:header>

            @foreach ($jadwal as $item)
                <tr>
                    <td>{{ $jadwal->firstItem() + $loop->index }}</td>
                    <td class="fw-semibold">{{ $item->hari }}</td>
                    <td class="text-nowrap">{{ substr($item->jam_mulai, 0, 5) }} – {{ substr($item->jam_selesai, 0, 5) }}</td>
                    <td>
                        <div class="fw-semibold">{{ $item->kelasKuliah->mataKuliah->nama_mk }} · Kelas {{ $item->kelasKuliah->nama_kelas }}</div>
                        <small class="text-muted">{{ $item->kelasKuliah->mataKuliah->kode_mk }} · {{ $item->kelasKuliah->tahunAkademik->tahun_akademik }} {{ $item->kelasKuliah->tahunAkademik->semester }}</small>
                    </td>
                    <td>{{ $item->dosen->nama }}</td>
                    <td>{{ $item->ruangan }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.akademik.jadwal-kuliah.edit', $item) }}" class="btn btn-sm btn-outline-primary">Ubah</a>

                        <form action="{{ route('admin.akademik.jadwal-kuliah.destroy', $item) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus jadwal {{ $item->kelasKuliah->mataKuliah->nama_mk }} hari {{ $item->hari }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-data-table>

        <x-pagination :paginator="$jadwal" />
    @endif
@endsection
