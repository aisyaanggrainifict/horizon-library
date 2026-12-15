@extends('layouts.app')
@section('title', 'Edit Buku')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Katalog perpustakaan</span><h1>Edit Buku</h1><p>Perbarui informasi {{ $book->judul }}.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data">@csrf @method('PUT') @include('books._form')</form></section>
@endsection