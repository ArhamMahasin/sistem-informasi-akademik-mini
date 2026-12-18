@extends('layouts.app')

@section('title', ($orang->exists ? 'Edit ' : 'Tambah ') . ucfirst($jenis))

@section('content')
<h2 class="fw-bold mb-3">{{ $orang->exists ? 'Edit' : 'Tambah' }} {{ ucfirst($jenis) }}</h2>

@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $pesan)<div>{{ $pesan }}</div>@endforeach
    </div>
@endif

<form method="POST" class="card card-body"
    action="{{ $orang->exists ? route("admin.$jenis.update", $orang->id) : route("admin.$jenis.store") }}">
    @csrf
    @if ($orang->exists) @method('PUT') @endif

    <label class="form-label">{{ strtoupper($nomor) }} (dipakai sebagai username)</label>
    <input name="{{ $nomor }}" value="{{ old($nomor, $orang->$nomor) }}" class="form-control mb-3" required>

    <label class="form-label">Nama</label>
    <input name="nama" value="{{ old('nama', $orang->nama) }}" class="form-control mb-3" required>

    <label class="form-label">Program Studi</label>
    <select name="program_studi_id" class="form-select mb-3" required>
        @foreach ($prodi as $id => $label)
            <option value="{{ $id }}" @selected(old('program_studi_id', $orang->program_studi_id) == $id)>{{ $label }}</option>
        @endforeach
    </select>

    @if ($jenis === 'mahasiswa')
        <label class="form-label">Angkatan</label>
        <select name="angkatan_id" class="form-select mb-3" required>
            @foreach ($angkatan as $id => $label)
                <option value="{{ $id }}" @selected(old('angkatan_id', $orang->angkatan_id) == $id)>{{ $label }}</option>
            @endforeach
        </select>

        <label class="form-label">Kelas Asal</label>
        <input name="kelas_asal" value="{{ old('kelas_asal', $orang->kelas_asal) }}" class="form-control mb-3" required>

        <label class="form-label">Semester Berjalan</label>
        <input type="number" name="semester_berjalan" min="1" max="14" value="{{ old('semester_berjalan', $orang->semester_berjalan ?? 1) }}" class="form-control mb-3" required>

        <label class="form-label">Status</label>
        <select name="status" class="form-select mb-3">
            @foreach ($status as $s)
                <option @selected(old('status', $orang->status) === $s)>{{ $s }}</option>
            @endforeach
        </select>
    @endif

    <label class="form-label">Password {{ $orang->exists ? '(kosongkan jika tidak diganti)' : 'awal' }}</label>
    <input type="password" name="password" class="form-control mb-3" autocomplete="new-password" @required(! $orang->exists)>

    <label class="form-label">Konfirmasi Password</label>
    <input type="password" name="password_confirmation" class="form-control mb-3" autocomplete="new-password" @required(! $orang->exists)>

    <div class="d-flex gap-2">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection