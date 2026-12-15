@extends('layouts.app')
@section('title', 'Pengelolaan Buku')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Area pengelolaan</span><h1>Pengelolaan Buku</h1><p>Tambah, ubah, dan kelola koleksi perpustakaan.</p></div>
        <div class="inline-actions"><a class="button button-light" href="{{ route('books.index') }}">Lihat katalog</a><a class="button button-gold" href="{{ route('books.create') }}">+ Tambah Buku</a></div>
    </div>
    <section class="panel">
        <div class="panel-header"><div><h2 class="section-title">Koleksi Buku</h2><p class="section-subtitle">{{ $books->total() }} judul</p></div></div>
        <div class="panel-body">
            <div class="table-scroll"><table class="data-table">
                <thead><tr><th>Judul</th><th>Kategori</th><th>Stok</th><th>Aksi pengelolaan</th></tr></thead>
                <tbody>
                    @forelse ($books as $book)
                        <tr>
                            <td><a class="cell-title" href="{{ route('books.show', $book) }}">{{ $book->judul }}</a><span class="cell-meta">{{ $book->penulis }}</span></td>
                            <td>{{ $book->category?->nama_category ?? '—' }}</td>
                            <td>{{ $book->stok }}</td>
                            <td><div class="inline-actions"><a class="button button-light button-small" href="{{ route('books.edit', $book) }}">Edit</a><form method="POST" action="{{ route('books.destroy', $book) }}" onsubmit="return confirm('Hapus buku ini?')">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><strong>Belum ada koleksi</strong>Buku yang dikelola akan tampil di sini.</div></td></tr>
                    @endforelse
                </tbody>
            </table></div>
            @if ($books->hasPages())<div class="pagination-wrap">{{ $books->links() }}</div>@endif
        </div>
    </section>
@endsection
