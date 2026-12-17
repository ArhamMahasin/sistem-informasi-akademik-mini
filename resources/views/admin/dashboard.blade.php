@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="mb-4">
        <h2 class="fw-bold">Dashboard Admin</h2>
        <p class="text-muted mb-0">Ringkasan data Sistem Informasi Akademik Mini.</p>
    </div>

    {{-- Semester aktif --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            @if ($tahunAktif)
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <small class="text-secondary fw-semibold">SEMESTER AKTIF</small>
                        <h4 class="fw-bold mb-1">{{ $tahunAktif->label }}</h4>
                        <div class="text-muted small">
                            {{ $tahunAktif->tanggal_mulai?->format('d M Y') }}
                            &ndash;
                            {{ $tahunAktif->tanggal_selesai?->format('d M Y') }}
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge {{ $tahunAktif->krsSedangDibuka() ? 'text-bg-success' : 'text-bg-secondary' }} fs-6 fw-normal">
                            KRS {{ $tahunAktif->krsSedangDibuka() ? 'dibuka' : 'ditutup' }}
                        </span>
                        <span class="badge {{ $tahunAktif->nilaiSedangDibuka() ? 'text-bg-success' : 'text-bg-secondary' }} fs-6 fw-normal">
                            Input nilai {{ $tahunAktif->nilaiSedangDibuka() ? 'dibuka' : 'ditutup' }}
                        </span>
                    </div>
                </div>
            @else
                <div class="alert alert-warning mb-0">
                    Belum ada semester aktif.
                    <a href="{{ route('admin.pengaturan.tahun-akademik.index') }}">Atur tahun akademik</a>.
                </div>
            @endif
        </div>
    </div>

    {{-- Statistik umum --}}
    <div class="row g-3 mb-4">
        @php
            $kartu = [
                ['label' => 'Akun Pengguna', 'nilai' => $statistik['akun']],
                ['label' => 'Mahasiswa Aktif', 'nilai' => $statistik['mahasiswa_aktif'], 'ket' => 'dari '.$statistik['mahasiswa_total'].' mahasiswa'],
                ['label' => 'Dosen', 'nilai' => $statistik['dosen']],
                ['label' => 'Program Studi', 'nilai' => $statistik['prodi']],
                ['label' => 'Mata Kuliah', 'nilai' => $statistik['mata_kuliah']],
            ];
        @endphp

        @foreach ($kartu as $item)
            <div class="col-6 col-md-4 col-xl">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">{{ $item['label'] }}</div>
                        <div class="fs-2 fw-bold">{{ number_format($item['nilai']) }}</div>
                        @isset($item['ket'])
                            <div class="text-muted small">{{ $item['ket'] }}</div>
                        @endisset
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Statistik semester aktif --}}
    @if ($tahunAktif)
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Kelas Semester Ini</div>
                        <div class="fs-2 fw-bold">{{ $semester['kelas'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Jadwal Kuliah</div>
                        <div class="fs-2 fw-bold">{{ $semester['jadwal'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">KRS Disimpan</div>
                        <div class="fs-2 fw-bold">{{ $semester['krs_disimpan'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">KRS Draft</div>
                        <div class="fs-2 fw-bold">{{ $semester['krs_draft'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Pintasan --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Pintasan</h5>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary">Akun Pengguna</a>
                <a href="{{ route('admin.akademik.program-studi.index') }}" class="btn btn-outline-primary">Data Akademik</a>
                <a href="{{ route('admin.pengaturan.tahun-akademik.index') }}" class="btn btn-outline-primary">Pengaturan Akademik</a>
                <a href="{{ route('admin.laporan.index') }}" class="btn btn-outline-primary">Laporan</a>
            </div>
        </div>
    </div>
@endsection