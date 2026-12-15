
@extends('layouts.app')

@section('title', 'Rekap Nilai Kelas')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Rekap Nilai Mahasiswa</h4>
            <p class="text-muted mb-0">
                {{ $kelas->mataKuliah->nama_mk ?? '-' }}
                — Kelas {{ $kelas->nama_kelas }}
            </p>
        </div>

        <a href="{{ route('dosen.rekap.index') }}" class="btn btn-outline-secondary">
            Kembali
        </a>
    </div>

    @if ($detailKrs->isEmpty())
        <div class="alert alert-info">
            Belum ada mahasiswa terdaftar di kelas ini.
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Kehadiran</th>
                            <th>Tugas</th>
                            <th>UTS</th>
                            <th>UAS</th>
                            <th>Praktikum</th>
                            <th>Nilai Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detailKrs as $index => $detail)
                            @php
                                $nilai = $detail->nilai;
                                $mhs = $detail->krs->mahasiswa ?? null;
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $mhs->nim ?? '-' }}</td>
                                <td>{{ $mhs->nama ?? '-' }}</td>
                                <td>{{ $nilai?->nilai_kehadiran ?? '-' }}</td>
                                <td>{{ $nilai?->nilai_tugas ?? '-' }}</td>
                                <td>{{ $nilai?->nilai_uts ?? '-' }}</td>
                                <td>{{ $nilai?->nilai_uas ?? '-' }}</td>
                                <td>{{ $nilai?->nilai_praktikum ?? '-' }}</td>
                                <td class="fw-bold">
                                    {{ $nilai?->nilai_akhir !== null
                                        ? number_format((float) $nilai->nilai_akhir, 2)
                                        : 'Belum dinilai' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
