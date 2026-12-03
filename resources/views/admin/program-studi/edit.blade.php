@extends('layouts.app')

@section('title', 'Ubah Program Studi')

@section('content')
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Program Studi', 'url' => route('admin.akademik.program-studi.index')],
        ['label' => 'Ubah'],
    ]" />

    <x-page-header
        title="Ubah Program Studi"
        description="Perbarui kode atau nama program studi."
    />

    <form action="{{ route('admin.akademik.program-studi.update', $programStudi) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.program-studi._form')
    </form>
@endsection
