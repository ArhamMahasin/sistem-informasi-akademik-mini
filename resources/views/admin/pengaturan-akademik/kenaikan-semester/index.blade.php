@extends('layouts.app')

@section('title', 'Kenaikan Semester')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Pengaturan Akademik', 'url' => route('admin.pengaturan.tahun-akademik.index')],
        ['label' => 'Kenaikan Semester'],
    ]" />

    <x-page-header
        title="Kenaikan Semester"
        description="Naikkan semester berjalan mahasiswa berstatus Aktif secara massal, satu tingkat per proses."
    />

    @include('admin.pengaturan-akademik.partials.nav')
    @include('admin.pengaturan-akademik.partials.flash')

    {{-- Filter angkatan --}}
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-5">
            <select name="angkatan_id" class="form-select" onchange="this.form.submit()">
                <option value="">Semua angkatan</option>
                @foreach ($angkatan as $a)
                    <option value="{{ $a->id }}" @selected((string) $angkatanId === (string) $a->id)>Angkatan {{ $a->tahun }}</option>
                @endforeach
            </select>
        </div>
        <noscript><div class="col-auto"><button class="btn btn-outline-primary">Terapkan</button></div></noscript>
    </form>

    <div class="row g-4">
        <div class="col-lg-7">
            <h6 class="fw-semibold mb-3">Sebaran semester mahasiswa aktif</h6>

            @if ($rekap->isEmpty())
                <div class="card border-0 shadow-sm">
                    <x-empty-state
                        title="Belum Ada Mahasiswa Aktif"
                        description="Tidak ada mahasiswa berstatus Aktif pada filter ini."
                    />
                </div>
            @else
                <x-data-table>
                    <x-slot:header>
                        <tr>
                            <th>Semester Saat Ini</th>
                            <th>Jumlah Mahasiswa</th>
                            <th>Setelah Dinaikkan</th>
                        </tr>
                    </x-slot:header>

                    @foreach ($rekap as $baris)
                        <tr>
                            <td>Semester {{ $baris->semester_berjalan }}</td>
                            <td>{{ $baris->jumlah }}</td>
                            <td>
                                @if ($baris->semester_berjalan >= $semesterMaksimal)
                                    <span class="text-secondary">Tetap (batas maksimal)</span>
                                @else
                                    Semester {{ $baris->semester_berjalan + 1 }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-data-table>
            @endif
        </div>

        <div class="col-lg-5">
            <form action="{{ route('admin.pengaturan.kenaikan-semester.store') }}" method="POST" class="card border-0 shadow-sm"
                  onsubmit="return confirm('Naikkan semester {{ $totalAktif }} mahasiswa aktif? Proses ini tidak dapat dibatalkan otomatis.')">
                @csrf
                <input type="hidden" name="angkatan_id" value="{{ $angkatanId }}">

                <div class="card-body p-4">
                    <h6 class="fw-semibold">Proses Kenaikan Semester</h6>
                    <p class="text-secondary small mb-3">
                        Akan memproses <strong>{{ $totalAktif }}</strong> mahasiswa aktif
                        {{ $angkatanId ? 'pada angkatan terpilih' : 'dari semua angkatan' }}.
                        Mahasiswa berstatus Cuti, Lulus, atau Nonaktif tidak ikut dinaikkan.
                    </p>

                    <x-alert type="warning" :dismissible="false" class="small">
                        Jalankan sekali saja setiap pergantian semester. Menjalankan dua kali akan menaikkan semester dua tingkat.
                    </x-alert>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="konfirmasi" value="1" id="konfirmasi">
                        <label class="form-check-label small" for="konfirmasi">
                            Saya sudah memastikan semester sebelumnya selesai dan proses ini belum dijalankan.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" @disabled($totalAktif === 0)>
                        Naikkan Semester
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
