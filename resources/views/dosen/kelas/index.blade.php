
@extends('layouts.app')

@section('title', 'Kelas yang Diampu')

@section('content')

    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dosen.dashboard')],
        ['label' => 'Kelas yang Diampu'],
    ]" />

    <x-page-header
        title="Kelas yang Diampu"
        description="Daftar mata kuliah dan kelas yang menjadi tanggung jawab Anda."
    />

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            @if ($kelas->isEmpty())

                <x-empty-state
                    title="Belum Ada Kelas"
                    description="Belum ada kelas yang ditugaskan kepada Anda pada semester ini."
                    icon="bi bi-journal-x"
                />

            @else

                <x-data-table>
                    <x-slot:header>
                        <tr>
                            <th>No.</th>
                            <th>Mata Kuliah</th>
                            <th>Kelas</th>
                            <th>Tahun Akademik</th>
                            <th>Semester</th>
                            <th>SKS</th>
                            <th>Entri KRS</th>
                            <th>Aksi</th>
                        </tr>
                    </x-slot:header>

                    @foreach ($kelas as $index => $item)
                        <tr>
                            <td>
                                {{ $kelas->firstItem() + $index }}
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    {{ $item->mataKuliah->nama_mk ?? '-' }}
                                </div>
                                <small class="text-secondary">
                                    {{ $item->mataKuliah->kode_mk ?? '-' }}
                                </small>
                            </td>

                            <td>
                                <span class="badge bg-primary">
                                    {{ $item->nama_kelas }}
                                </span>
                            </td>

                            <td>
                                {{ $item->tahunAkademik->tahun_akademik ?? '-' }}
                            </td>

                            <td>
                                {{ $item->tahunAkademik->semester ?? '-' }}
                            </td>

                            <td>
                                {{ $item->mataKuliah->sks ?? '-' }}
                            </td>

                            <td>
                                {{ $item->detail_krs_count }}
                            </td>

                            <td>
                                <div class="d-flex flex-wrap gap-2">

                                    <a
                                        href="{{ route('dosen.kelas.mahasiswa', $item->id) }}"
                                        class="btn btn-sm btn-primary"
                                    >
                                        <i class="bi bi-people me-1"></i>
                                        Lihat Mahasiswa
                                    </a>

                                    <a
                                        href="{{ route('dosen.kelas.nilai', $item->id) }}"
                                        class="btn btn-sm btn-success"
                                    >
                                        <i class="bi bi-pencil-square me-1"></i>
                                        Input Nilai
                                    </a>

                                </div>
                            </td>
                        </tr>
                    @endforeach

                </x-data-table>

                <x-pagination :paginator="$kelas" />

            @endif

        </div>
    </div>

@endsection
