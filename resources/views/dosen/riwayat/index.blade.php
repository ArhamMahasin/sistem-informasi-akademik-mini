@extends('layouts.app')

@section('title', 'Riwayat Nilai')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold">Riwayat Nilai</h4>
        <p class="text-muted">
            Catatan seluruh perubahan nilai pada kelas yang diampu.
            Riwayat ini hanya dapat dilihat dan tidak dapat diubah atau dihapus.
        </p>
    </div>

    @if ($riwayatNilai->isEmpty())
        <div class="alert alert-info">
            Belum ada perubahan nilai yang tercatat.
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
                            <th>Tahun Akademik</th>
                            <th>Rincian Perubahan</th>
                            <th>Diubah Oleh</th>
                            <th>Waktu Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatNilai as $index => $riwayat)
                            @php
                                $perubahan = [
                                    'Kehadiran' => [
                                        $riwayat->nilai_kehadiran_lama,
                                        $riwayat->nilai_kehadiran_baru,
                                    ],
                                    'Tugas' => [
                                        $riwayat->nilai_tugas_lama,
                                        $riwayat->nilai_tugas_baru,
                                    ],
                                    'UTS' => [
                                        $riwayat->nilai_uts_lama,
                                        $riwayat->nilai_uts_baru,
                                    ],
                                    'UAS' => [
                                        $riwayat->nilai_uas_lama,
                                        $riwayat->nilai_uas_baru,
                                    ],
                                    'Praktikum' => [
                                        $riwayat->nilai_praktikum_lama,
                                        $riwayat->nilai_praktikum_baru,
                                    ],
                                    'Nilai Akhir' => [
                                        $riwayat->nilai_akhir_lama,
                                        $riwayat->nilai_akhir_baru,
                                    ],
                                    'Nilai Huruf' => [
                                        $riwayat->nilai_huruf_lama,
                                        $riwayat->nilai_huruf_baru,
                                    ],
                                    'Bobot' => [
                                        $riwayat->bobot_lama,
                                        $riwayat->bobot_baru,
                                    ],
                                ];
                            @endphp

                            <tr>
                                <td>{{ $riwayatNilai->firstItem() + $index }}</td>
                                <td>{{ $riwayat->nim ?? '-' }}</td>
                                <td>{{ $riwayat->nama_mahasiswa ?? '-' }}</td>
                                <td>
                                    <div>{{ $riwayat->nama_mk ?? '-' }}</div>
                                    <small class="text-muted">
                                        {{ $riwayat->kode_mk ?? '-' }}
                                    </small>
                                </td>
                                <td>{{ $riwayat->nama_kelas ?? '-' }}</td>
                                <td>
                                    <div>{{ $riwayat->tahun_akademik ?? '-' }}</div>
                                    <small class="text-muted">
                                        {{ $riwayat->semester ?? '-' }}
                                    </small>
                                </td>
                                <td>
                                    <details>
                                        <summary class="text-primary" style="cursor: pointer;">
                                            Lihat perubahan
                                        </summary>

                                        <div class="mt-2">
                                            <table class="table table-sm table-bordered mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Komponen</th>
                                                        <th>Nilai Lama</th>
                                                        <th>Nilai Baru</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($perubahan as $nama => $nilai)
                                                        <tr>
                                                            <td>{{ $nama }}</td>
                                                            <td>
                                                                {{ $nilai[0] === null
                                                                    ? '-'
                                                                    : (is_numeric($nilai[0])
                                                                        ? number_format((float) $nilai[0], 2)
                                                                        : $nilai[0]) }}
                                                            </td>
                                                            <td class="fw-semibold">
                                                                {{ $nilai[1] === null
                                                                    ? '-'
                                                                    : (is_numeric($nilai[1])
                                                                        ? number_format((float) $nilai[1], 2)
                                                                        : $nilai[1]) }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </details>
                                </td>
                                <td>{{ $riwayat->dosen->nama ?? '-' }}</td>
                                <td>
                                    {{ $riwayat->created_at?->format('d-m-Y H:i:s') ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $riwayatNilai->links() }}
        </div>
    @endif
</div>
@endsection
