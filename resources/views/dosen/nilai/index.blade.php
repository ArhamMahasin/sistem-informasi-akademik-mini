@extends('layouts.app')

@section('title', 'Input dan Ubah Nilai')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Input dan Ubah Nilai</h4>
            <p class="text-muted mb-0">
                {{ $kelas->mataKuliah->nama_mk ?? '-' }}
                — Kelas {{ $kelas->nama_kelas }}
            </p>
        </div>

        <a href="{{ route('dosen.kelas.index') }}" class="btn btn-outline-secondary">
            Kembali
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            Ada data yang belum benar. Periksa kembali nilai yang dimasukkan.
        </div>
    @endif

    @if (!$kelas->tahunAkademik || !$kelas->tahunAkademik->nilaiSedangDibuka())
        <div class="alert alert-warning">
            Periode input nilai sedang ditutup oleh administrator.
        </div>
    @elseif ($detailKrs->isEmpty())
        <div class="alert alert-info">
            Belum ada mahasiswa dengan KRS yang disimpan di kelas ini.
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>Bobot penilaian:</strong>
                    Kehadiran 10%, Tugas 20%, UTS 25%, UAS 30%, Praktikum 15%.
                    Masukkan nilai dalam rentang 0–100.
                </div>

                <form method="POST"
                      action="{{ route('dosen.kelas.nilai.simpan', $kelas->id) }}">
                    @csrf

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Kehadiran</th>
                                    <th>Tugas</th>
                                    <th>UTS</th>
                                    <th>UAS</th>
                                    <th>Praktikum</th>
                                    <th>Nilai Akhir Tersimpan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detailKrs as $detail)
                                    @php
                                        $nilai = $detail->nilai;
                                        $id = $detail->id;
                                        $mhs = $detail->krs->mahasiswa ?? null;
                                    @endphp

                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $mhs->nama ?? '-' }}
                                            </div>
                                            <small class="text-muted">
                                                {{ $mhs->nim ?? '-' }}
                                            </small>
                                        </td>

                                        @foreach ([
                                            'nilai_kehadiran',
                                            'nilai_tugas',
                                            'nilai_uts',
                                            'nilai_uas',
                                            'nilai_praktikum'
                                        ] as $field)
                                            <td style="min-width: 115px">
                                                <input
                                                    type="number"
                                                    class="form-control form-control-sm"
                                                    name="nilai[{{ $id }}][{{ $field }}]"
                                                    min="0"
                                                    max="100"
                                                    step="0.01"
                                                    value="{{ old("nilai.$id.$field", $nilai?->$field) }}"
                                                    required
                                                >
                                            </td>
                                        @endforeach

                                        <td class="fw-bold">
                                            {{ $nilai?->nilai_akhir !== null
                                                ? number_format((float) $nilai->nilai_akhir, 2)
                                                : 'Belum dihitung' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Simpan Semua Nilai
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection