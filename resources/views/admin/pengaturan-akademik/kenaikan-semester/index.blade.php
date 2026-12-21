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
        description="Naikkan semester seluruh mahasiswa berstatus Aktif dan Cuti satu tingkat. Hanya dapat dijalankan satu kali untuk setiap tahun akademik."
    />

    @include('admin.pengaturan-akademik.partials.nav')
    @include('admin.pengaturan-akademik.partials.flash')

    <div class="row g-4">
        <div class="col-lg-7">
            <h6 class="fw-semibold mb-3">Sebaran semester mahasiswa aktif dan cuti</h6>

            <form method="GET" class="mb-3">
                <select name="angkatan_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua angkatan</option>
                    @foreach ($angkatan as $a)
                        <option value="{{ $a->id }}" @selected((string) $angkatanId === (string) $a->id)>Angkatan {{ $a->tahun }}</option>
                    @endforeach
                </select>
                <div class="form-text">Filter angkatan hanya mengubah tampilan tabel. Proses kenaikan selalu berlaku untuk semua angkatan.</div>
                <noscript><button class="btn btn-outline-primary mt-2">Terapkan</button></noscript>
            </form>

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
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="fw-semibold mb-3">Proses Kenaikan Semester</h6>

                    @if (! $aktif)
                        <x-alert type="warning" :dismissible="false">
                            Belum ada semester aktif. Tentukan semester aktif terlebih dahulu.
                        </x-alert>
                    @elseif ($riwayat)
                        <x-alert type="info" :dismissible="false">
                            Kenaikan semester untuk <strong>{{ $aktif->label }}</strong> sudah dijalankan pada {{ $waktuJalan->format('d/m/Y H:i') }}: {{ $riwayat->jumlah_naik }} mahasiswa naik, {{ $riwayat->jumlah_dilewati }} dilewati. Proses ini tidak dapat diulang untuk tahun akademik yang sama.
                        </x-alert>
                    @else
                        <p class="text-secondary small mb-3">
                            Semester aktif: <strong>{{ $aktif->label }}</strong>.
                            Akan menaikkan <strong>{{ $jumlahLayak }}</strong> mahasiswa (Aktif dan Cuti) dari semua angkatan.
                            @if ($jumlahDilewati > 0)
                                {{ $jumlahDilewati }} mahasiswa dilewati karena sudah semester {{ $semesterMaksimal }}.
                            @endif
                            Mahasiswa berstatus Cuti ikut dinaikkan karena semester cuti tetap dihitung. Mahasiswa Lulus atau Nonaktif tidak ikut.
                        </p>

                        <x-alert type="warning" :dismissible="false" class="small">
                            Setelah dijalankan, proses ini terkunci untuk {{ $aktif->label }} dan tidak dapat diulang.
                        </x-alert>

                        <form action="{{ route('admin.pengaturan.kenaikan-semester.store') }}" method="POST"
                              onsubmit="return confirm('Naikkan semester {{ $jumlahLayak }} mahasiswa (Aktif dan Cuti) untuk {{ $aktif->label }}? Proses ini hanya dapat dijalankan satu kali.')">
                            @csrf

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="konfirmasi" value="1" id="konfirmasi">
                                <label class="form-check-label small" for="konfirmasi">
                                    Saya sudah memastikan semester sebelumnya selesai dan siap menaikkan semester.
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100" @disabled($jumlahLayak === 0)>
                                Naikkan Semester
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection