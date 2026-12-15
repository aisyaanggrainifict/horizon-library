@extends('layouts.app')
@section('title', 'Tambah Buku')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Katalog perpustakaan</span><h1>Tambah Buku</h1><p>Lengkapi informasi koleksi yang akan dicatat.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('books.store') }}" enctype="multipart/form-data">@csrf @include('books._form')</form></section>
@endsection