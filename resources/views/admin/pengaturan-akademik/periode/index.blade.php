@extends('layouts.app')

@section('title', 'Periode KRS & Nilai')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Pengaturan Akademik', 'url' => route('admin.pengaturan.tahun-akademik.index')],
        ['label' => 'Periode KRS & Nilai'],
    ]" />

    <x-page-header
        title="Periode KRS & Nilai"
        description="Buka atau tutup periode pengisian KRS dan periode perubahan nilai untuk semester aktif."
    />

    @include('admin.pengaturan-akademik.partials.nav')
    @include('admin.pengaturan-akademik.partials.flash')

    @if (! $aktif)
        <div class="card border-0 shadow-sm">
            <x-empty-state
                title="Belum Ada Semester Aktif"
                description="Periode hanya dapat diatur untuk semester yang sedang aktif."
            >
                <x-slot:actions>
                    <a href="{{ route('admin.pengaturan.tahun-akademik.index') }}" class="btn btn-primary">
                        Atur Semester Aktif
                    </a>
                </x-slot:actions>
            </x-empty-state>
        </div>
    @else
        @php
            $batasAwal = $aktif->tanggal_mulai->format('Y-m-d') . 'T00:00';
            $batasAkhir = $aktif->tanggal_selesai->format('Y-m-d') . 'T23:59';
        @endphp

        <x-alert type="info" :dismissible="false">
            Semester aktif: <strong>{{ $aktif->label }}</strong>.
            Tanggal mulai dan selesai wajib diisi untuk membuka periode, dan harus berada dalam rentang semester aktif
            ({{ $aktif->tanggal_mulai->format('d/m/Y') }} – {{ $aktif->tanggal_selesai->format('d/m/Y') }}).
            Periode yang sudah ditutup dapat dibuka kembali kapan saja.
        </x-alert>

        @php
            $periode = [
                [
                    'jenis' => 'krs',
                    'judul' => 'Periode Pengisian KRS',
                    'keterangan' => 'Saat dibuka, mahasiswa dapat mengisi, mengubah, dan membatalkan KRS.',
                    'dibuka' => $aktif->krs_dibuka,
                    'berlaku' => $aktif->krsSedangDibuka(),
                    'mulai' => $aktif->tanggal_mulai_krs,
                    'selesai' => $aktif->tanggal_selesai_krs,
                ],
                [
                    'jenis' => 'nilai',
                    'judul' => 'Periode Perubahan Nilai',
                    'keterangan' => 'Saat dibuka, dosen dapat menginput dan mengubah nilai kelas yang diampu. Setelah ditutup, nilai terkunci.',
                    'dibuka' => $aktif->nilai_dibuka,
                    'berlaku' => $aktif->nilaiSedangDibuka(),
                    'mulai' => $aktif->tanggal_mulai_nilai,
                    'selesai' => $aktif->tanggal_selesai_nilai,
                ],
            ];
        @endphp

        <div class="row g-4">
            @foreach ($periode as $p)
                @php
                    // old() hanya dipakai untuk form yang barusan dikirim.
                    $formIni = old('jenis') === $p['jenis'];
                    $nilaiDibuka = $formIni ? (bool) old('dibuka') : $p['dibuka'];
                    $nilaiMulai = $formIni ? old('tanggal_mulai') : $p['mulai']?->format('Y-m-d\TH:i');
                    $nilaiSelesai = $formIni ? old('tanggal_selesai') : $p['selesai']?->format('Y-m-d\TH:i');
                @endphp

                <div class="col-lg-6">
                    <form action="{{ route('admin.pengaturan.periode.update') }}" method="POST" class="card border-0 shadow-sm h-100">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="jenis" value="{{ $p['jenis'] }}">

                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h5 class="fw-bold mb-0">{{ $p['judul'] }}</h5>
                                <x-status-badge :status="$p['berlaku'] ? 'Dibuka' : 'Ditutup'" />
                            </div>
                            <p class="text-secondary small">{{ $p['keterangan'] }}</p>

                            @if ($p['dibuka'] && ! $p['berlaku'])
                                <p class="small text-warning-emphasis bg-warning-subtle rounded p-2">
                                    Status diatur "Dibuka", tetapi saat ini di luar rentang tanggal yang ditentukan.
                                </p>
                            @endif

                            <div class="mb-3">
                                <label class="form-label d-block">Status</label>
                                <div class="btn-group" role="group">
                                    <input type="radio" class="btn-check" name="dibuka" value="1"
                                           id="{{ $p['jenis'] }}_buka" @checked($nilaiDibuka)>
                                    <label class="btn btn-outline-success" for="{{ $p['jenis'] }}_buka">Dibuka</label>

                                    <input type="radio" class="btn-check" name="dibuka" value="0"
                                           id="{{ $p['jenis'] }}_tutup" @checked(! $nilaiDibuka)>
                                    <label class="btn btn-outline-danger" for="{{ $p['jenis'] }}_tutup">Ditutup</label>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="{{ $p['jenis'] }}_mulai" class="form-label">Mulai</label>
                                    <input type="datetime-local" id="{{ $p['jenis'] }}_mulai" name="tanggal_mulai"
                                           value="{{ $nilaiMulai }}" min="{{ $batasAwal }}" max="{{ $batasAkhir }}" class="form-control">
                                </div>
                                <div class="col-sm-6">
                                    <label for="{{ $p['jenis'] }}_selesai" class="form-label">Selesai</label>
                                    <input type="datetime-local" id="{{ $p['jenis'] }}_selesai" name="tanggal_selesai"
                                           value="{{ $nilaiSelesai }}" min="{{ $batasAwal }}" max="{{ $batasAkhir }}" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="card-footer bg-white border-0 px-4 pb-4">
                            <button type="submit" class="btn btn-primary">Simpan Periode</button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
@endsection