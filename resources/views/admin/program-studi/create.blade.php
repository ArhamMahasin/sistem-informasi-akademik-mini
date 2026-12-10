@extends('layouts.app')

@section('title', 'Tambah Program Studi')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Program Studi', 'url' => route('admin.akademik.program-studi.index')],
        ['label' => 'Tambah'],
    ]" />

    <x-page-header
        title="Tambah Program Studi"
        description="Kode program studi harus unik dan akan ditulis dengan huruf kapital."
    />

    <form action="{{ route('admin.akademik.program-studi.store') }}" method="POST">
        @csrf
        @include('admin.program-studi._form')
    </form>
@endsection
