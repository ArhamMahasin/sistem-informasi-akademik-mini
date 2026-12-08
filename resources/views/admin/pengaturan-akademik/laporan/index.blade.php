@extends('layouts.app')

@section('title', 'Laporan Akademik')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Laporan Akademik'],
    ]" />

    <x-page-header
        title="Laporan Akademik"
        description="Ringkasan KRS, kelas, dan nilai per tahun akademik."
    />

    @include('admin.pengaturan-akademik.partials.nav')

    @if (! empty($galat))
        <x-alert type="danger" :dismissible="false">
            <div class="fw-semibold mb-1">Laporan tidak dapat ditampilkan:</div>
            <ul class="mb-2 ps-3">
                @foreach ($galat as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
            <a href="{{ route('admin.laporan.index') }}" class="btn btn-sm btn-outline-danger">Kembali ke laporan</a>
        </x-alert>
    @elseif (! $terpilih)
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Tahun Akademik"
                description="Laporan tersedia setelah tahun akademik ditambahkan."
            />
        </div>
    @else
        {{-- Filter --}}
        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-4">
                <label class="form-label small text-secondary mb-1">Tahun Akademik</label>
                <select name="tahun_akademik_id" class="form-select">
                    @foreach ($daftarTahun as $ta)
                        <option value="{{ $ta->id }}" @selected($ta->id === $terpilih->id)>
                            {{ $ta->label }}{{ $ta->status_aktif ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-secondary mb-1">Program Studi</label>
                <select name="program_studi_id" class="form-select">
                    <option value="">Semua program studi</option>
                    @foreach ($daftarProdi as $prodi)
                        <option value="{{ $prodi->id }}" @selected($prodiId === $prodi->id)>{{ $prodi->nama_prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary">Tampilkan</button>
            </div>
        </form>

        {{-- Ringkasan --}}
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <x-stat-card title="Mahasiswa Aktif" :value="$mahasiswaAktif" :description="'Per ' . $acuan->format('d/m/Y') . ' (riwayat status)'" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card title="Sudah Mengisi KRS" :value="$sudahKrs" :description="$persenKrs . '% dari mahasiswa aktif'" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card title="Jumlah Kelas" :value="$jumlahKelas" :description="'Pada ' . $terpilih->label" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card
                    title="Rata-rata Nilai Akhir"
                    :value="$rataRataNilai !== null ? number_format($rataRataNilai, 2, ',', '.') : '-'"
                    :description="$totalNilai . ' nilai tersimpan'"
                />
            </div>
        </div>

        <div class="row g-4">
            {{-- Keterisian KRS per program studi --}}
            <div class="col-lg-7">
                <h6 class="fw-semibold mb-3">Keterisian KRS per Program Studi</h6>

                @if ($perProdi->isEmpty())
                    <div class="card border-0 shadow-sm">
                        <x-empty-state title="Belum Ada Program Studi" description="Data program studi belum tersedia." />
                    </div>
                @else
                    <x-data-table>
                        <x-slot:header>
                            <tr>
                                <th>Program Studi</th>
                                <th class="text-end">Mahasiswa Aktif</th>
                                <th class="text-end">Sudah KRS</th>
                                <th class="text-end">Persentase</th>
                            </tr>
                        </x-slot:header>

                        @foreach ($perProdi as $prodi)
                            @php
                                $persen = $prodi->mahasiswa_aktif > 0
                                    ? round($prodi->sudah_krs / $prodi->mahasiswa_aktif * 100)
                                    : 0;
                            @endphp
                            <tr>
                                <td>{{ $prodi->nama_prodi }}</td>
                                <td class="text-end">{{ $prodi->mahasiswa_aktif }}</td>
                                <td class="text-end">{{ $prodi->sudah_krs }}</td>
                                <td class="text-end">{{ $persen }}%</td>
                            </tr>
                        @endforeach
                    </x-data-table>
                @endif
            </div>

            {{-- Sebaran nilai --}}
            <div class="col-lg-5">
                <h6 class="fw-semibold mb-3">Sebaran Nilai Huruf</h6>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        @if ($totalNilai === 0)
                            <p class="text-secondary mb-0">Belum ada nilai yang disimpan dosen pada filter ini.</p>
                        @else
                            @foreach ($sebaranNilai as $huruf => $jumlah)
                                @php $persen = round($jumlah / $totalNilai * 100); @endphp
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <span class="fw-bold" style="width: 1.5rem;">{{ $huruf }}</span>
                                    <div class="progress flex-grow-1" role="progressbar" aria-label="Nilai {{ $huruf }}"
                                         aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100" style="height: .75rem;">
                                        <div class="progress-bar" style="width: {{ $persen }}%"></div>
                                    </div>
                                    <span class="small text-secondary text-end" style="width: 5rem;">{{ $jumlah }} ({{ $persen }}%)</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection