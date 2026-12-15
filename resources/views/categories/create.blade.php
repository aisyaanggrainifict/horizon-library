@extends('layouts.app')
@section('title', 'Tambah Kategori')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Susunan koleksi</span><h1>Tambah Kategori</h1><p>Buat kelompok untuk koleksi perpustakaan.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('categories.store') }}">@csrf @include('categories._form')</form></section>
@endsection