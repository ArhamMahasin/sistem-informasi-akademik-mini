
@extends('layouts.app')

@section('title', 'Jadwal Mengajar')

@section('content')

    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dosen.dashboard')],
        ['label' => 'Jadwal Mengajar'],
    ]" />

    <x-page-header
        title="Jadwal Mengajar"
        description="Daftar jadwal perkuliahan yang menjadi tanggung jawab Anda."
    />

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            @if ($jadwal->isEmpty())

                <x-empty-state
                    title="Belum Ada Jadwal"
                    description="Belum ada jadwal mengajar yang ditugaskan kepada Anda."
                    icon="bi bi-calendar-x"
                />

            @else

                <x-data-table>
                    <x-slot:header>
                        <tr>
                            <th>No.</th>
                            <th>Hari</th>
                            <th>Waktu</th>
                            <th>Mata Kuliah</th>
                            <th>Kelas</th>
                            <th>Ruangan</th>
                            <th>Tahun Akademik</th>
                        </tr>
                    </x-slot:header>

                    @foreach ($jadwal as $index => $item)
                        <tr>
                            <td>{{ $jadwal->firstItem() + $index }}</td>
                            <td>{{ $item->hari }}</td>
                            <td>
                                {{ substr($item->jam_mulai, 0, 5) }}
                                -
                                {{ substr($item->jam_selesai, 0, 5) }}
                            </td>
                            <td>
                                {{ $item->kelasKuliah->mataKuliah->nama_mk ?? '-' }}
                            </td>
                            <td>
                                {{ $item->kelasKuliah->nama_kelas ?? '-' }}
                            </td>
                            <td>{{ $item->ruangan }}</td>
                            <td>
                                {{ $item->kelasKuliah->tahunAkademik->tahun_akademik ?? '-' }}
                            </td>
                        </tr>
                    @endforeach

                </x-data-table>

                <x-pagination :paginator="$jadwal" />

            @endif

        </div>
    </div>

@endsection
