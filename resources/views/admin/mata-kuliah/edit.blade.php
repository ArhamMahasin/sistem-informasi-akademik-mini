@extends('layouts.app')

@section('title', 'Ubah Mata Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('admin.akademik.mata-kuliah.index')],
        ['label' => 'Ubah'],
    ]" />

    <x-page-header
        title="Ubah Mata Kuliah"
        description="Perbarui data mata kuliah."
    />

    <form action="{{ route('admin.akademik.mata-kuliah.update', $mataKuliah) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.mata-kuliah._form')
    </form>
@endsection
