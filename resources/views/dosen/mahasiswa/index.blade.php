
@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dosen.dashboard')],
        ['label' => 'Kelas yang Diampu', 'url' => route('dosen.kelas.index')],
        ['label' => 'Daftar Mahasiswa'],
    ]" />

    <x-page-header
        title="Daftar Mahasiswa"
        description="Mahasiswa yang terdaftar pada kelas yang Anda ampu."
    />

    @if (session('success'))
        <x-alert type="success">
            {{ session('success') }}
        </x-alert>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-2">
                {{ $kelas->mataKuliah->nama_mk ?? '-' }}
            </h5>

            <div class="row text-secondary">
                <div class="col-md-3">
                    <small>Kode Mata Kuliah</small>
                    <div class="fw-semibold text-dark">
                        {{ $kelas->mataKuliah->kode_mk ?? '-' }}
                    </div>
                </div>

                <div class="col-md-3">
                    <small>Kelas</small>
                    <div class="fw-semibold text-dark">
                        {{ $kelas->nama_kelas }}
                    </div>
                </div>

                <div class="col-md-3">
                    <small>Tahun Akademik</small>
                    <div class="fw-semibold text-dark">
                        {{ $kelas->tahunAkademik->tahun_akademik ?? '-' }}
                    </div>
                </div>

                <div class="col-md-3">
                    <small>Semester</small>
                    <div class="fw-semibold text-dark">
                        {{ $kelas->tahunAkademik->semester ?? '-' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Mahasiswa Terdaftar</h5>

        <span class="badge bg-primary">
            {{ $mahasiswa->total() }} Mahasiswa
        </span>
    </div>

    @if ($mahasiswa->isEmpty())

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <x-empty-state
                    title="Belum Ada Mahasiswa"
                    description="Belum ada mahasiswa dengan KRS berstatus disimpan pada kelas ini."
                    icon="bi bi-people"
                />
            </div>
        </div>

    @else

        <x-data-table>
            <x-slot:header>
                <tr>
                    <th width="60">No.</th>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Program Studi</th>
                    <th>Status Nilai</th>
                    <th>Aksi</th>
                </tr>
            </x-slot:header>

            @foreach ($mahasiswa as $index => $mhs)
                @php
                    $detail = $mhs->krs
                        ->flatMap->detailKrs
                        ->firstWhere('kelas_kuliah_id', $kelas->id);

                    $sudahDinilai = $detail && $detail->nilai;
                @endphp

                <tr>
                    <td>
                        {{ $mahasiswa->firstItem() + $index }}
                    </td>

                    <td>
                        {{ $mhs->nim }}
                    </td>

                    <td class="fw-semibold">
                        {{ $mhs->nama }}
                    </td>

                    <td>
                        {{ $mhs->programStudi->nama_prodi ?? '-' }}
                    </td>

                    <td>
                        @if ($sudahDinilai)
                            <span class="badge bg-success">
                                Sudah Diinput
                            </span>
                        @else
                            <span class="badge bg-warning text-dark">
                                Belum Diinput
                            </span>
                        @endif
                    </td>

                    <td>
                        <a href="{{ route('dosen.kelas.nilai', $kelas->id) }}"
                            class="btn btn-sm btn-primary">
                             <i class="bi bi-pencil-square"></i>
                             Input Nilai
                        </a>
                    </td>
                </tr>
            @endforeach
        </x-data-table>

        <x-pagination :paginator="$mahasiswa" />

    @endif

    <div class="mt-3">
        <a href="{{ route('dosen.kelas.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Kembali ke Daftar Kelas
        </a>
    </div>

</div>
@endsection
