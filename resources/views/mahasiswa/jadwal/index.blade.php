@extends('layouts.app')

@section('title', 'Jadwal Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('mahasiswa.dashboard')],
        ['label' => 'Jadwal Kuliah'],
    ]" />

    <x-page-header
        title="Jadwal Kuliah"
        description="Jadwal perkuliahan Anda pada semester aktif berdasarkan KRS yang sudah disimpan."
    />

    @if (!$tahunAktif)
        <div class="alert alert-warning">Belum ada semester aktif. Hubungi administrator.</div>
    @elseif (!$krs)
        <div class="alert alert-info">
            Jadwal belum tersedia karena KRS semester {{ $tahunAktif->label }} belum disimpan.
            <a href="{{ route('mahasiswa.krs.index') }}">Isi KRS sekarang</a>.
        </div>
    @else
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Semester</div>
                        <div class="fs-5 fw-bold">{{ $tahunAktif->label }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Mata Kuliah</div>
                        <div class="fs-2 fw-bold">{{ $totalMataKuliah }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Total SKS</div>
                        <div class="fs-2 fw-bold">{{ $totalSks }}</div>
                    </div>
                </div>
            </div>
        </div>

        @forelse ($jadwalPerHari as $hari => $daftar)
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-3">{{ $hari }}</h5>

                    <div class="table-responsive">
                        <table
                            class="table align-middle mb-0 w-100"
                            style="table-layout: fixed; min-width: 850px;"
                        >
                            <colgroup>
                                <col style="width: 13%">
                                <col style="width: 27%">
                                <col style="width: 8%">
                                <col style="width: 22%">
                                <col style="width: 20%">
                                <col style="width: 10%">
                            </colgroup>

                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Mata Kuliah</th>
                                    <th>Kelas</th>
                                    <th>Dosen</th>
                                    <th>Ruangan</th>
                                    <th class="text-end">SKS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftar as $jadwal)
                                    <tr>
                                        <td class="fw-semibold">
                                            {{ substr($jadwal->jam_mulai, 0, 5) }} &ndash; {{ substr($jadwal->jam_selesai, 0, 5) }}
                                        </td>
                                        <td class="text-break">
                                            {{ $jadwal->nama_mk }}
                                            <div class="text-muted small">{{ $jadwal->kode_mk }}</div>
                                        </td>
                                        <td>{{ $jadwal->kelas }}</td>
                                        <td class="text-break">{{ $jadwal->dosen ?? '-' }}</td>
                                        <td class="text-break">{{ $jadwal->ruangan ?? '-' }}</td>
                                        <td class="text-end">{{ $jadwal->sks }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="alert alert-info">Mata kuliah di KRS Anda belum memiliki jadwal.</div>
        @endforelse
    @endif
@endsection
