@extends('layouts.app')

@section('title', 'Ubah Jadwal Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Jadwal Kuliah', 'url' => route('admin.akademik.jadwal-kuliah.index')],
        ['label' => 'Ubah'],
    ]" />

    <x-page-header
        title="Ubah Jadwal Kuliah"
        description="Perubahan akan diperiksa kembali terhadap jadwal lain agar tidak bentrok."
    />

    <form action="{{ route('admin.akademik.jadwal-kuliah.update', $jadwalKuliah) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.jadwal._form')
    </form>
@endsection
