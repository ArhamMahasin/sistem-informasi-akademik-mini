@extends('layouts.app')

@section('title', 'Informasi Akademik')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('mahasiswa.dashboard')],
        ['label' => 'Informasi Akademik'],
    ]" />

    <x-page-header
        title="Informasi Akademik"
        description="Lihat ringkasan hasil studi dan informasi akademik Anda."
    />

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-stat-card
                title="Indeks Prestasi (IP)"
                value="{{ number_format($ip, 2) }}"
                description="Semester berjalan"
            />
        </div>

        <div class="col-md-4">
            <x-stat-card
                title="Indeks Prestasi Kumulatif (IPK)"
                value="{{ number_format($ipk, 2) }}"
                description="Seluruh semester"
            />
        </div>

        <div class="col-md-4">
            <x-stat-card
                title="Total SKS Lulus"
                value="{{ $totalSksLulus }}"
                description="SKS dari mata kuliah yang telah lulus"
            />
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4" id="jadwal-kuliah">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Jadwal Kuliah</h5>

            @if ($jadwalKuliah->isEmpty())
                <p class="text-muted mb-0">
                    Belum ada jadwal kuliah untuk semester berjalan.
                </p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Hari</th>
                                <th>Mata Kuliah</th>
                                <th>Dosen</th>
                                <th>Waktu</th>
                                <th>Ruangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jadwalKuliah as $jadwal)
                                <tr>
                                    <td>{{ $jadwal->hari }}</td>
                                    <td>
                                        {{ $jadwal->kelasKuliah?->mataKuliah?->nama_mk ?? '-' }}
                                    </td>
                                    <td>{{ $jadwal->dosen?->nama ?? '-' }}</td>
                                    <td>
                                        {{ $jadwal->jam_mulai }} - {{ $jadwal->jam_selesai }}
                                    </td>
                                    <td>{{ $jadwal->ruangan ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm" id="riwayat-nilai">
        <div class="card-body p-4">
            <h5 class="fw-semibold mb-3">Riwayat Nilai</h5>

            @if ($riwayatNilai->isEmpty())
                <p class="text-muted mb-0">
                    Belum ada riwayat nilai yang tersedia.
                </p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Mata Kuliah</th>
                                <th>Semester</th>
                                <th>SKS</th>
                                <th>Nilai Akhir</th>
                                <th>Nilai Huruf</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatNilai as $detail)
                                <tr>
                                    <td>
                                        {{ $detail->kelasKuliah?->mataKuliah?->nama_mk ?? '-' }}
                                    </td>
                                    <td>
                                        {{ $detail->krs?->tahunAkademik?->tahun_akademik ?? '-' }}
                                        {{ $detail->krs?->tahunAkademik?->semester ?? '' }}
                                    </td>
                                    <td>
                                        {{ $detail->kelasKuliah?->mataKuliah?->sks ?? 0 }}
                                    </td>
                                    <td>{{ $detail->nilai?->nilai_akhir ?? '-' }}</td>
                                    <td>{{ $detail->nilai?->nilai_huruf ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection