@extends('layouts.app')

@section('title', 'Ubah Kelas Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Kelas Kuliah', 'url' => route('admin.akademik.kelas-kuliah.index')],
        ['label' => 'Ubah'],
    ]" />

    <x-page-header
        title="Ubah Kelas Kuliah"
        description="Kelas yang sudah dipilih mahasiswa tidak dapat dipindah mata kuliah atau tahun akademiknya."
    />

    <form action="{{ route('admin.akademik.kelas-kuliah.update', $kelasKuliah) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.kelas._form')
    </form>
@endsection
