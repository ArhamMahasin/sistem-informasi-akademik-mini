@extends('layouts.app')

@section('title', 'Tahun Akademik')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Pengaturan Akademik', 'url' => route('admin.pengaturan.tahun-akademik.index')],
        ['label' => 'Tahun Akademik'],
    ]" />

    <x-page-header
        title="Tahun Akademik"
        description="Kelola tahun akademik, semester ganjil/genap, dan semester yang sedang aktif."
    >
        <x-slot:actions>
            <a href="{{ route('admin.pengaturan.tahun-akademik.create') }}" class="btn btn-primary">
                + Tambah Tahun Akademik
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('admin.pengaturan-akademik.partials.nav')
    @include('admin.pengaturan-akademik.partials.flash')

    {{-- Ringkasan semester aktif --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
                <p class="text-secondary mb-1">Semester aktif saat ini</p>
                @if ($aktif)
                    <h5 class="fw-bold mb-1">{{ $aktif->label }}</h5>
                    <small class="text-secondary">
                        {{ $aktif->tanggal_mulai->translatedFormat('d M Y') }} –
                        {{ $aktif->tanggal_selesai->translatedFormat('d M Y') }}
                    </small>
                @else
                    <h5 class="fw-bold mb-1">Belum ditentukan</h5>
                    <small class="text-secondary">Pilih salah satu tahun akademik lalu klik "Jadikan Aktif".</small>
                @endif
            </div>
            @if ($aktif)
                <div class="d-flex gap-2 align-items-start">
                    <span class="small text-secondary">KRS</span>
                    <x-status-badge :status="$aktif->krsSedangDibuka() ? 'Dibuka' : 'Ditutup'" />
                    <span class="small text-secondary ms-2">Nilai</span>
                    <x-status-badge :status="$aktif->nilaiSedangDibuka() ? 'Dibuka' : 'Ditutup'" />
                </div>
            @endif
        </div>
    </div>

    {{-- Pencarian dan filter --}}
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari tahun akademik, contoh 2026">
        </div>
        <div class="col-md-3">
            <select name="semester" class="form-select">
                <option value="">Semua semester</option>
                <option value="Ganjil" @selected($semester === 'Ganjil')>Ganjil</option>
                <option value="Genap" @selected($semester === 'Genap')>Genap</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Terapkan</button>
            @if ($cari !== '' || $semester)
                <a href="{{ route('admin.pengaturan.tahun-akademik.index') }}" class="btn btn-light border">Reset</a>
            @endif
        </div>
    </form>

    @if ($tahunAkademik->isEmpty())
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Tahun Akademik"
                description="Tambahkan tahun akademik pertama untuk mulai mengatur semester."
            />
        </div>
    @else
        <x-data-table>
            <x-slot:header>
                <tr>
                    <th>No</th>
                    <th>Tahun Akademik</th>
                    <th>Semester</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </x-slot:header>

            @foreach ($tahunAkademik as $item)
                <tr>
                    <td>{{ $tahunAkademik->firstItem() + $loop->index }}</td>
                    <td class="fw-semibold">{{ $item->tahun_akademik }}</td>
                    <td><x-status-badge :status="$item->semester" /></td>
                    <td class="text-nowrap small">
                        {{ $item->tanggal_mulai->format('d/m/Y') }} – {{ $item->tanggal_selesai->format('d/m/Y') }}
                    </td>
                    <td><x-status-badge :status="$item->status_aktif ? 'Aktif' : 'Nonaktif'" /></td>
                    <td class="text-end text-nowrap">
                        @unless ($item->status_aktif)
                            <form action="{{ route('admin.pengaturan.tahun-akademik.aktifkan', $item) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Jadikan {{ $item->label }} sebagai semester aktif? Periode KRS dan nilai semester lama akan ditutup.')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-success">Jadikan Aktif</button>
                            </form>
                        @endunless

                        <a href="{{ route('admin.pengaturan.tahun-akademik.edit', $item) }}" class="btn btn-sm btn-outline-primary">Ubah</a>

                        @unless ($item->status_aktif)
                            <form action="{{ route('admin.pengaturan.tahun-akademik.destroy', $item) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus tahun akademik {{ $item->label }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </x-data-table>

        <x-pagination :paginator="$tahunAkademik" />
    @endif
@endsection
