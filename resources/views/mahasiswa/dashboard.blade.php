@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
    <div class="mb-4">
        <h2 class="fw-bold">Dashboard Mahasiswa</h2>
        <p class="text-muted mb-0">Selamat datang, {{ $mahasiswa->nama }}.</p>
    </div>

    {{-- Identitas --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="text-muted small">NIM</div>
                    <div class="fw-semibold">{{ $mahasiswa->nim }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Program Studi</div>
                    <div class="fw-semibold">{{ $mahasiswa->programStudi?->nama_prodi ?? '-' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Angkatan</div>
                    <div class="fw-semibold">{{ $mahasiswa->angkatan?->tahun ?? '-' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Semester / Kelas</div>
                    <div class="fw-semibold">{{ $mahasiswa->semester_berjalan }} / {{ $mahasiswa->kelas_asal }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan akademik --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">IPK</div>
                    <div class="fs-2 fw-bold">{{ number_format($ipk, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">SKS Lulus</div>
                    <div class="fs-2 fw-bold">{{ $sksLulus }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Semester Aktif</div>
                    @if ($tahunAktif)
                        <div class="fs-5 fw-bold">{{ $tahunAktif->label }}</div>
                        @if ($tahunAktif->krsSedangDibuka())
                            <span class="badge text-bg-success fw-normal">
                                KRS dibuka s.d. {{ $tahunAktif->tanggal_selesai_krs?->format('d M Y') }}
                            </span>
                        @else
                            <span class="badge text-bg-secondary fw-normal">KRS ditutup</span>
                        @endif
                    @else
                        <div class="text-muted">Belum ada semester aktif.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Status KRS --}}
    @if ($tahunAktif)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h5 class="fw-semibold mb-0">Status KRS</h5>
                    <a href="{{ route('mahasiswa.krs.index') }}" class="btn btn-sm btn-primary">Buka KRS</a>
                </div>

                @if (!$krsAktif)
                    <p class="text-muted mb-0">Anda belum mengisi KRS pada semester ini.</p>
                @elseif ($krsAktif->status === 'disimpan')
                    <p class="mb-0">
                        <span class="badge text-bg-success fw-normal">Disimpan</span>
                        &middot; {{ $krsAktif->detailKrs->count() }} mata kuliah
                        &middot; {{ $krsAktif->total_sks }} SKS
                    </p>
                @else
                    <p class="mb-0">
                        <span class="badge text-bg-warning fw-normal">Draft</span>
                        &middot; {{ $krsAktif->detailKrs->count() }} mata kuliah
                        &middot; {{ $krsAktif->total_sks }} SKS &middot; belum disimpan
                    </p>
                @endif
            </div>
        </div>
    @endif

    {{-- Jadwal hari ini --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Jadwal Kuliah Hari Ini ({{ $hariIni }})</h5>

            @forelse ($jadwalHariIni as $jadwal)
                <div class="d-flex justify-content-between border-bottom py-2">
                    <div>
                        <div class="fw-semibold">{{ $jadwal->mata_kuliah ?? '-' }}</div>
                        <small class="text-muted">Kelas {{ $jadwal->kelas }} &middot; {{ $jadwal->ruangan }}</small>
                    </div>
                    <div class="text-end fw-semibold">
                        {{ substr($jadwal->jam_mulai, 0, 5) }} &ndash; {{ substr($jadwal->jam_selesai, 0, 5) }}
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">
                    Tidak ada jadwal kuliah hari ini.
                    @if (!$krsAktif || $krsAktif->status !== 'disimpan')
                        Jadwal muncul setelah KRS disimpan.
                    @endif
                </p>
            @endforelse
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Pintasan</h5>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('mahasiswa.krs.index') }}" class="btn btn-outline-primary">Kartu Rencana Studi</a>
                <a href="{{ route('mahasiswa.akademik.index') }}" class="btn btn-outline-primary">Informasi Akademik</a>
            </div>
        </div>
    </div>
@endsection