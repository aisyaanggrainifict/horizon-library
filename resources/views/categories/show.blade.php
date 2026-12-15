@extends('layouts.app')
@section('title', 'Detail Kategori')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Susunan koleksi</span><h1>{{ $category->nama_category }}</h1><p>{{ $category->deskripsi ?: 'Kategori koleksi perpustakaan.' }}</p></div><a class="button button-light" href="{{ route('categories.index') }}">Kembali ke Kategori</a></div>
    <section class="panel"><div class="panel-header"><div><h2 class="section-title">Buku dalam kategori</h2><p class="section-subtitle">{{ $category->books->count() }} judul</p></div></div><div class="panel-body"><div class="table-scroll"><table class="data-table"><thead><tr><th>Judul</th><th>Penulis</th><th>Tahun</th><th>Stok</th><th></th></tr></thead><tbody>
        @forelse($category->books as $book)<tr><td><a class="cell-title" href="{{ route('books.show', $book) }}">{{ $book->judul }}</a></td><td>{{ $book->penulis }}</td><td>{{ $book->tahun_terbit ?: '—' }}</td><td>{{ $book->stok }}</td><td><a class="text-link" href="{{ route('books.show', $book) }}">Lihat buku &rarr;</a></td></tr>@empty<tr><td colspan="5"><div class="empty-state">Belum ada buku dalam kategori ini.</div></td></tr>@endforelse
    </tbody></table></div></div></section>
@endsection