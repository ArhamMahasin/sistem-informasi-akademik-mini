
@extends('layouts.app')

@section('title', 'Riwayat Nilai')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold">Riwayat Nilai</h4>
        <p class="text-muted">
            Daftar nilai yang pernah diinput atau diperbarui pada kelas yang diampu.
        </p>
    </div>

    @if ($detailKrs->isEmpty())
        <div class="alert alert-info">
            Belum ada riwayat nilai yang tersimpan.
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
                            <th>Mata Kuliah</th>
                            <th>Kelas</th>
                            <th>Nilai Akhir</th>
                            <th>Terakhir Diperbarui</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detailKrs as $index => $detail)
                            @php
                                $mhs = $detail->krs->mahasiswa ?? null;
                                $nilai = $detail->nilai;
                                $mk = $detail->kelasKuliah->mataKuliah ?? null;
                            @endphp
                            <tr>
                                <td>{{ $detailKrs->firstItem() + $index }}</td>
                                <td>{{ $mhs->nim ?? '-' }}</td>
                                <td>{{ $mhs->nama ?? '-' }}</td>
                                <td>{{ $mk->nama_mk ?? '-' }}</td>
                                <td>{{ $detail->kelasKuliah->nama_kelas ?? '-' }}</td>
                                <td class="fw-bold">
                                    {{ number_format((float) $nilai->nilai_akhir, 2) }}
                                </td>
                                <td>
                                    {{ $nilai->updated_at?->format('d-m-Y H:i') ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $detailKrs->links() }}
        </div>
    @endif
</div>
@endsection
