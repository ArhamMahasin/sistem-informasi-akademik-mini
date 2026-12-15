@extends('layouts.app')

@section('title', 'Tambah Mata Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Mata Kuliah', 'url' => route('admin.akademik.mata-kuliah.index')],
        ['label' => 'Tambah'],
    ]" />

    <x-page-header
        title="Tambah Mata Kuliah"
        description="Semester ganjil/genap mata kuliah ditentukan dari nomor semesternya."
    />

    <form action="{{ route('admin.akademik.mata-kuliah.store') }}" method="POST">
        @csrf
        @include('admin.mata-kuliah._form')
    </form>
@endsection
