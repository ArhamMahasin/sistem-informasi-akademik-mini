@extends('layouts.app')

@section('title', 'Tambah Jadwal Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Jadwal Kuliah', 'url' => route('admin.akademik.jadwal-kuliah.index')],
        ['label' => 'Tambah'],
    ]" />

    <x-page-header
        title="Tambah Jadwal Kuliah"
        description="Jadwal tidak boleh bentrok: hari dan jam yang beririsan tidak boleh memakai ruangan atau dosen yang sama pada tahun akademik yang sama."
    />

    <form action="{{ route('admin.akademik.jadwal-kuliah.store') }}" method="POST">
        @csrf
        @include('admin.jadwal._form')
    </form>
@endsection
