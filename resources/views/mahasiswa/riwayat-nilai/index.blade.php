@extends('layouts.app')

@section('title', 'Riwayat Nilai')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('mahasiswa.dashboard')],
        ['label' => 'Riwayat Nilai'],
    ]" />

    <x-page-header
        title="Riwayat Nilai"
        description="Seluruh nilai akhir yang sudah diinput dosen, dikelompokkan per semester."
    />

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">IPK</div>
                    <div class="fs-2 fw-bold">{{ number_format($ipk, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">SKS Lulus</div>
                    <div class="fs-2 fw-bold">{{ $sksLulus }}</div>
                </div>
            </div>
        </div>
    </div>

    @forelse ($perSemester as $semester)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h5 class="fw-semibold mb-0">{{ $semester->label }}</h5>
                    <div class="text-muted">
                        {{ $semester->sks }} SKS &middot;
                        IP <span class="fw-bold text-body">{{ number_format($semester->ip, 2) }}</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Mata Kuliah</th>
                                <th class="text-end">SKS</th>
                                <th class="text-end">Nilai Akhir</th>
                                <th class="text-center">Huruf</th>
                                <th class="text-end">Bobot</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($semester->rincian as $detail)
                                <tr>
                                    <td>{{ $detail->kelasKuliah->mataKuliah->kode_mk }}</td>
                                    <td>{{ $detail->kelasKuliah->mataKuliah->nama_mk }}</td>
                                    <td class="text-end">{{ $detail->kelasKuliah->mataKuliah->sks }}</td>
                                    <td class="text-end">{{ number_format($detail->nilai->nilai_akhir, 2) }}</td>
                                    <td class="text-center fw-semibold">{{ $detail->nilai->nilai_huruf ?? '-' }}</td>
                                    <td class="text-end">
                                        {{ $detail->nilai->bobot !== null ? number_format($detail->nilai->bobot, 2) : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @empty
        <div class="alert alert-info">Belum ada nilai yang tersedia.</div>
    @endforelse
@endsection