@extends('layouts.app')

@section('title', 'Dashboard Dosen')

@section('content')
    <div class="mb-4">
        <h2 class="fw-bold">Dashboard Dosen</h2>
        <p class="text-muted mb-0">Selamat datang, {{ $dosen->nama }}.</p>
    </div>

    @if (!$tahunAktif)
        <div class="alert alert-warning">Belum ada semester aktif. Hubungi administrator.</div>
    @else
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <small class="text-secondary fw-semibold">SEMESTER AKTIF</small>
                    <h4 class="fw-bold mb-0">{{ $tahunAktif->label }}</h4>
                </div>

                @if ($tahunAktif->nilaiSedangDibuka())
                    <span class="badge text-bg-success fs-6 fw-normal">
                        Input nilai dibuka s.d. {{ $tahunAktif->tanggal_selesai_nilai?->format('d M Y') }}
                    </span>
                @else
                    <span class="badge text-bg-secondary fs-6 fw-normal">Input nilai ditutup</span>
                @endif
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Kelas Diampu</div>
                        <div class="fs-2 fw-bold">{{ $jumlahKelas }}</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Mahasiswa (KRS disimpan)</div>
                        <div class="fs-2 fw-bold">{{ $jumlahMahasiswa }}</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Nilai Belum Diisi</div>
                        <div class="fs-2 fw-bold">{{ $nilaiBelumDiisi }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-semibold mb-3">Jadwal Mengajar Hari Ini ({{ $hariIni }})</h5>

                @forelse ($jadwalHariIni as $jadwal)
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <div>
                            <div class="fw-semibold">{{ $jadwal->kelasKuliah->mataKuliah->nama_mk ?? '-' }}</div>
                            <small class="text-muted">
                                Kelas {{ $jadwal->kelasKuliah->nama_kelas }} &middot; {{ $jadwal->ruangan }}
                            </small>
                        </div>
                        <div class="text-end fw-semibold">
                            {{ substr($jadwal->jam_mulai, 0, 5) }} &ndash; {{ substr($jadwal->jam_selesai, 0, 5) }}
                        </div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Tidak ada jadwal mengajar hari ini.</p>
                @endforelse
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Pintasan</h5>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('dosen.kelas.index') }}" class="btn btn-outline-primary">Kelas &amp; Input Nilai</a>
                <a href="{{ route('dosen.jadwal.index') }}" class="btn btn-outline-primary">Jadwal Mengajar</a>
                <a href="{{ route('dosen.rekap.index') }}" class="btn btn-outline-primary">Rekap Nilai</a>
                <a href="{{ route('dosen.riwayat.index') }}" class="btn btn-outline-primary">Riwayat Nilai</a>
            </div>
        </div>
    </div>
@endsection