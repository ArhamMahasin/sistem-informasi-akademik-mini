@extends('layouts.app')

@section('title', 'Kartu Rencana Studi')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('mahasiswa.dashboard')],
        ['label' => 'Kartu Rencana Studi'],
    ]" />

    <x-page-header
        title="Kartu Rencana Studi"
        description="Lihat mata kuliah dan rencanakan pengambilan mata kuliah untuk semester berjalan."
    />

    @php
        $kelasTerpilihIds = $krs?->detailKrs
            ->pluck('kelas_kuliah_id')
            ->all() ?? [];

        $krsBisaDiubah = $periodeKrsDibuka
            && (!$krs || $krs->status === 'draft');

        $jumlahWajib = $kelasWajib->unique('mata_kuliah_id')->count();

        $jumlahWajibTerpilih = $krs?->detailKrs
            ->filter(fn ($detail) =>
                (int) $detail->kelasKuliah->mataKuliah->semester
                    === (int) $mahasiswa->semester_berjalan
                && $detail->kelasKuliah->nama_kelas === $mahasiswa->kelas_asal
            )
            ->unique(fn ($detail) => $detail->kelasKuliah->mata_kuliah_id)
            ->count() ?? 0;

        $semuaWajibTerpilih = $jumlahWajibTerpilih >= $jumlahWajib;

        $bolehAmbilTambahan = $totalSksWajib <= $batasSks
            && $semuaWajibTerpilih;
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="fw-semibold mb-1">Terjadi kesalahan</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (!$tahunAktif)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Belum ada periode akademik yang aktif. Informasi KRS belum tersedia.
        </div>
    @else
        {{-- Informasi Periode Akademik --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h5 class="fw-semibold mb-1">Periode Akademik</h5>
                        <p class="text-muted mb-0">
                            Tahun Akademik
                            {{ $tahunAktif->tahun_akademik }}
                            {{ $tahunAktif->semester }}
                        </p>
                    </div>

                    @if ($periodeKrsDibuka)
                        <span class="badge bg-success-subtle text-success px-3 py-2">
                            Periode KRS Dibuka
                        </span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary px-3 py-2">
                            Periode KRS Ditutup
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Ringkasan KRS --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <x-stat-card
                    title="IP Semester Sebelumnya"
                    :value="$ipSebelumnya !== null ? number_format($ipSebelumnya, 2) : '-'"
                    description="Digunakan untuk menentukan batas SKS"
                />
            </div>

            <div class="col-md-4">
                <x-stat-card
                    title="Batas Maksimal SKS"
                    :value="$batasSks"
                    description="Batas pengambilan SKS semester ini"
                />
            </div>

            <div class="col-md-4">
                <x-stat-card
                    title="Sisa SKS"
                    :value="$sisaSks"
                    description="Sisa dari batas maksimal SKS"
                />
            </div>
        </div>

        {{-- Status KRS --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="fw-semibold mb-1">Status Kartu Rencana Studi</h5>

                        @if (!$krs)
                            <p class="text-muted mb-0">
                                Anda belum memiliki KRS untuk periode akademik ini.
                            </p>
                        @elseif ($krs->status === 'draft')
                            <p class="text-muted mb-0">
                                KRS masih dalam status draft.
                            </p>
                        @else
                            <p class="text-muted mb-0">
                                KRS telah disimpan dan tidak dapat diubah oleh mahasiswa.
                            </p>
                        @endif
                    </div>

                    @if (!$krs)
                        <span class="badge bg-secondary-subtle text-secondary px-3 py-2">
                            Belum Dibuat
                        </span>
                    @elseif ($krs->status === 'draft')
                        <span class="badge bg-warning-subtle text-warning px-3 py-2">
                            Draft
                        </span>
                    @else
                        <span class="badge bg-success-subtle text-success px-3 py-2">
                            Disimpan
                        </span>
                    @endif
                </div>

                @if ($krs)
                    <hr>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <small class="text-muted d-block">Total SKS Diambil</small>
                            <span class="fw-semibold">
                                {{ $krs->total_sks }} SKS
                            </span>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Jumlah Mata Kuliah</small>
                            <span class="fw-semibold">
                                {{ $krs->detailKrs->count() }} kelas
                            </span>
                        </div>
                    </div>

                    @if ($krsBisaDiubah && $krs->detailKrs->isNotEmpty())
                        <hr>

                        <form
                            action="{{ route('mahasiswa.krs.simpan') }}"
                            method="POST"
                            onsubmit="return confirm('Simpan KRS sebagai pilihan final? Setelah disimpan, KRS tidak dapat diubah lagi.');"
                        >
                            @csrf

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>
                                Simpan KRS
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        {{-- Informasi Prioritas Mata Kuliah --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-semibold mb-2">Ketentuan Pengambilan Mata Kuliah</h5>

                <ul class="text-muted mb-0">
                    <li>
                        Mata kuliah semester berjalan menjadi prioritas utama.
                    </li>
                    <li>
                        Mata kuliah semester berjalan wajib diambil pada kelas yang sesuai dengan kelas asal mahasiswa ({{ $mahasiswa->kelas_asal }}).
                    </li>
                    <li>
                        Pengambilan SKS tidak boleh melebihi batas maksimal berdasarkan IP semester sebelumnya.
                    </li>
                    <li>
                        Mata kuliah tambahan hanya dapat diambil setelah mata kuliah semester berjalan terpenuhi dan masih tersedia sisa SKS.
                    </li>
                    <li>
                        Mata kuliah tambahan harus berasal dari program studi yang sama dan semester dengan jenis ganjil/genap yang sesuai.
                    </li>
                    <li>
                        Setiap mata kuliah hanya dapat diambil dalam satu kelas paralel.
                    </li>
                </ul>
            </div>
        </div>

        {{-- Mata Kuliah Wajib --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-semibold mb-1">Mata Kuliah Semester Berjalan</h5>
                        <p class="text-muted mb-0">
                            Mata kuliah prioritas untuk semester {{ $mahasiswa->semester_berjalan }}.
                        </p>
                    </div>

                    <span class="badge bg-primary-subtle text-primary px-3 py-2">
                        {{ $totalSksWajib }} SKS
                    </span>
                </div>

                @if ($kelasWajib->isEmpty())
                    <p class="text-muted mb-0">
                        Belum tersedia kelas mata kuliah untuk semester berjalan.
                    </p>
                @else
                    @if ($totalSksWajib > $batasSks)
                        <div class="alert alert-warning">
                            Total SKS mata kuliah semester berjalan melebihi batas maksimal
                            {{ $batasSks }} SKS. Silakan pilih mata kuliah semester berjalan
                            sesuai batas SKS Anda. Mata kuliah tambahan tidak dapat diambil.
                        </div>
                    @endif

                    @foreach ($kelasWajib->groupBy('mata_kuliah_id') as $kelasPerMataKuliah)
                        @php
                            $mataKuliah = $kelasPerMataKuliah->first()->mataKuliah;
                        @endphp

                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                <div>
                                    <h6 class="fw-semibold mb-1">
                                        {{ $mataKuliah->nama_mk }}
                                    </h6>
                                    <small class="text-muted">
                                        {{ $mataKuliah->kode_mk }}
                                        &middot;
                                        Semester {{ $mataKuliah->semester }}
                                        &middot;
                                        {{ $mataKuliah->sks }} SKS
                                    </small>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Kelas</th>
                                            <th>Dosen</th>
                                            <th>Jadwal</th>
                                            <th>Ruangan</th>
                                            <th>Status</th>
                                            @if ($krsBisaDiubah)
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($kelasPerMataKuliah as $kelas)
                                            @php
                                                $detailTerpilih = $krs?->detailKrs
                                                    ->firstWhere('kelas_kuliah_id', $kelas->id);
                                            @endphp

                                            <tr>
                                                <td>{{ $kelas->nama_kelas }}</td>
                                                <td>
                                                    @if ($kelas->jadwalKuliah->isNotEmpty())
                                                        {{ $kelas->jadwalKuliah->map(fn ($jadwal) => $jadwal->dosen?->nama ?? '-')->unique()->implode(', ') }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>
                                                    @forelse ($kelas->jadwalKuliah as $jadwal)
                                                        <div>
                                                            {{ $jadwal->hari }},
                                                            {{ $jadwal->jam_mulai }} -
                                                            {{ $jadwal->jam_selesai }}
                                                        </div>
                                                    @empty
                                                        -
                                                    @endforelse
                                                </td>
                                                <td>
                                                    @forelse ($kelas->jadwalKuliah as $jadwal)
                                                        <div>{{ $jadwal->ruangan ?? '-' }}</div>
                                                    @empty
                                                        -
                                                    @endforelse
                                                </td>
                                                <td>
                                                    @if ($detailTerpilih)
                                                        <span class="badge bg-success-subtle text-success">
                                                            Terpilih
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary-subtle text-secondary">
                                                            Belum Dipilih
                                                        </span>
                                                    @endif
                                                </td>

                                                @if ($krsBisaDiubah)
                                                    <td>
                                                        @if ($detailTerpilih)
                                                            <form
                                                                action="{{ route('mahasiswa.krs.hapus', $detailTerpilih->id) }}"
                                                                method="POST"
                                                                onsubmit="return confirm('Hapus kelas ini dari KRS?');"
                                                            >
                                                                @csrf
                                                                @method('DELETE')

                                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                    <i class="bi bi-trash"></i>
                                                                    Hapus
                                                                </button>
                                                            </form>
                                                        @else
                                                            <form
                                                                action="{{ route('mahasiswa.krs.tambah') }}"
                                                                method="POST"
                                                            >
                                                                @csrf
                                                                <input
                                                                    type="hidden"
                                                                    name="kelas_kuliah_id"
                                                                    value="{{ $kelas->id }}"
                                                                >

                                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                                    <i class="bi bi-plus-circle"></i>
                                                                    Pilih
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        {{-- Mata Kuliah Tambahan --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-semibold mb-1">Mata Kuliah Tambahan</h5>
                <p class="text-muted mb-3">
                    Mata kuliah dari semester lain dengan jenis semester yang sama.
                </p>

                @if (!$bolehAmbilTambahan)
                    <div class="alert alert-info">
                        Mata kuliah tambahan dapat dipilih setelah seluruh mata kuliah
                        semester berjalan terpenuhi dan total SKS wajib tidak melebihi
                        batas maksimal.
                    </div>
                @endif

                @if ($kelasTambahan->isEmpty())
                    <p class="text-muted mb-0">
                        Belum tersedia mata kuliah tambahan untuk periode ini.
                    </p>
                @else
                    @foreach ($kelasTambahan->groupBy('mata_kuliah_id') as $kelasPerMataKuliah)
                        @php
                            $mataKuliah = $kelasPerMataKuliah->first()->mataKuliah;
                        @endphp

                        <div class="border rounded-3 p-3 mb-3">
                            <div class="mb-3">
                                <h6 class="fw-semibold mb-1">
                                    {{ $mataKuliah->nama_mk }}
                                </h6>
                                <small class="text-muted">
                                    {{ $mataKuliah->kode_mk }}
                                    &middot;
                                    Semester {{ $mataKuliah->semester }}
                                    &middot;
                                    {{ $mataKuliah->sks }} SKS
                                </small>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Kelas</th>
                                            <th>Dosen</th>
                                            <th>Jadwal</th>
                                            <th>Ruangan</th>
                                            <th>Status</th>
                                            @if ($krsBisaDiubah)
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($kelasPerMataKuliah as $kelas)
                                            @php
                                                $detailTerpilih = $krs?->detailKrs
                                                    ->firstWhere('kelas_kuliah_id', $kelas->id);
                                            @endphp

                                            <tr>
                                                <td>{{ $kelas->nama_kelas }}</td>
                                                <td>
                                                    @if ($kelas->jadwalKuliah->isNotEmpty())
                                                        {{ $kelas->jadwalKuliah->map(fn ($jadwal) => $jadwal->dosen?->nama ?? '-')->unique()->implode(', ') }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>
                                                    @forelse ($kelas->jadwalKuliah as $jadwal)
                                                        <div>
                                                            {{ $jadwal->hari }},
                                                            {{ $jadwal->jam_mulai }} -
                                                            {{ $jadwal->jam_selesai }}
                                                        </div>
                                                    @empty
                                                        -
                                                    @endforelse
                                                </td>
                                                <td>
                                                    @forelse ($kelas->jadwalKuliah as $jadwal)
                                                        <div>{{ $jadwal->ruangan ?? '-' }}</div>
                                                    @empty
                                                        -
                                                    @endforelse
                                                </td>
                                                <td>
                                                    @if ($detailTerpilih)
                                                        <span class="badge bg-success-subtle text-success">
                                                            Terpilih
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary-subtle text-secondary">
                                                            Belum Dipilih
                                                        </span>
                                                    @endif
                                                </td>

                                                @if ($krsBisaDiubah)
                                                    <td>
                                                        @if ($detailTerpilih)
                                                            <form
                                                                action="{{ route('mahasiswa.krs.hapus', $detailTerpilih->id) }}"
                                                                method="POST"
                                                                onsubmit="return confirm('Hapus kelas ini dari KRS?');"
                                                            >
                                                                @csrf
                                                                @method('DELETE')

                                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                    <i class="bi bi-trash"></i>
                                                                    Hapus
                                                                </button>
                                                            </form>
                                                        @elseif ($bolehAmbilTambahan)
                                                            <form
                                                                action="{{ route('mahasiswa.krs.tambah') }}"
                                                                method="POST"
                                                            >
                                                                @csrf
                                                                <input
                                                                    type="hidden"
                                                                    name="kelas_kuliah_id"
                                                                    value="{{ $kelas->id }}"
                                                                >

                                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                                    <i class="bi bi-plus-circle"></i>
                                                                    Pilih
                                                                </button>
                                                            </form>
                                                        @else
                                                            <span class="text-muted small">
                                                                Belum tersedia
                                                            </span>
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    @endif
@endsection
