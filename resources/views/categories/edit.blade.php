@extends('layouts.app')
@section('title', 'Edit Kategori')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Susunan koleksi</span><h1>Edit Kategori</h1><p>Perbarui {{ $category->nama_category }}.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('categories.update', $category) }}">@csrf @method('PUT') @include('categories._form')</form></section>
@endsection