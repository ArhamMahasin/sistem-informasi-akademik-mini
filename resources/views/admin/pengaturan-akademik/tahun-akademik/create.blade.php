@extends('layouts.app')

@section('title', 'Tambah Tahun Akademik')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Tahun Akademik', 'url' => route('admin.pengaturan.tahun-akademik.index')],
        ['label' => 'Tambah'],
    ]" />

    <x-page-header
        title="Tambah Tahun Akademik"
        description="Satu tahun akademik memiliki semester Ganjil dan Genap yang ditambahkan terpisah."
    />

    <form action="{{ route('admin.pengaturan.tahun-akademik.store') }}" method="POST">
        @csrf
        @include('admin.pengaturan-akademik.tahun-akademik._form')
    </form>
@endsection
