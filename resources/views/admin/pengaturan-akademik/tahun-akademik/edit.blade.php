@extends('layouts.app')

@section('title', 'Ubah Tahun Akademik')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Tahun Akademik', 'url' => route('admin.pengaturan.tahun-akademik.index')],
        ['label' => 'Ubah'],
    ]" />

    <x-page-header
        title="Ubah Tahun Akademik"
        :description="'Mengubah data ' . $tahunAkademik->label . '.'"
    />

    <form action="{{ route('admin.pengaturan.tahun-akademik.update', $tahunAkademik) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.pengaturan-akademik.tahun-akademik._form')
    </form>
@endsection
