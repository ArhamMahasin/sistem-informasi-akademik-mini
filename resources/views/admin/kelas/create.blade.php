@extends('layouts.app')

@section('title', 'Tambah Kelas Kuliah')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Kelas Kuliah', 'url' => route('admin.akademik.kelas-kuliah.index')],
        ['label' => 'Tambah'],
    ]" />

    <x-page-header
        title="Tambah Kelas Kuliah"
        description="Mata kuliah semester ganjil hanya dapat dibuka pada semester Ganjil, begitu pula untuk semester genap."
    />

    <form action="{{ route('admin.akademik.kelas-kuliah.store') }}" method="POST">
        @csrf
        @include('admin.kelas._form')
    </form>
@endsection
