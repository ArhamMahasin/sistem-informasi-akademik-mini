@extends('layouts.app')

@section('title', 'Ubah Angkatan')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Angkatan', 'url' => route('admin.akademik.angkatan.index')],
        ['label' => 'Ubah'],
    ]" />

    <x-page-header
        title="Ubah Angkatan"
        description="Perbarui tahun angkatan."
    />

    <form action="{{ route('admin.akademik.angkatan.update', $angkatan) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.angkatan._form')
    </form>
@endsection
