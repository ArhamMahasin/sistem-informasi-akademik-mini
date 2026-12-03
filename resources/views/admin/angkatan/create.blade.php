@extends('layouts.app')

@section('title', 'Tambah Angkatan')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Angkatan', 'url' => route('admin.akademik.angkatan.index')],
        ['label' => 'Tambah'],
    ]" />

    <x-page-header
        title="Tambah Angkatan"
        description="Satu tahun angkatan hanya boleh didaftarkan satu kali."
    />

    <form action="{{ route('admin.akademik.angkatan.store') }}" method="POST">
        @csrf
        @include('admin.angkatan._form')
    </form>
@endsection
