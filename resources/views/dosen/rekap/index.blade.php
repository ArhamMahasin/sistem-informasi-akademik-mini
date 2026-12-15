
@extends('layouts.app')

@section('title', 'Rekap Nilai')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold">Rekap Nilai</h4>
        <p class="text-muted">Pilih kelas untuk melihat rekap nilai mahasiswa.</p>
    </div>

    @if ($kelas->isEmpty())
        <div class="alert alert-info">
            Belum ada kelas yang diampu.
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Mata Kuliah</th>
                            <th>Kelas</th>
                            <th>Tahun Akademik</th>
                            <th>Jumlah Mahasiswa</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kelas as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    {{ $item->mataKuliah->nama_mk ?? '-' }}
                                </td>
                                <td>{{ $item->nama_kelas }}</td>
                                <td>
                                    {{ $item->tahunAkademik->tahun_akademik ?? '-' }}
                                    {{ $item->tahunAkademik->semester ?? '' }}
                                </td>
                                <td>{{ $item->jumlah_mahasiswa }}</td>
                                <td>
                                    <a href="{{ route('dosen.rekap.kelas', $item->id) }}"
                                       class="btn btn-sm btn-primary">
                                        Lihat Rekap
                                    </a>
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
