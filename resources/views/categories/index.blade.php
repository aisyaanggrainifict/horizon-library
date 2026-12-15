@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Susunan koleksi</span><h1>Kategori</h1><p>Kelompokkan koleksi agar mudah ditemukan.</p></div><a class="button button-gold" href="{{ route('categories.create') }}">+ Tambah Kategori</a></div>
    <section class="panel"><div class="panel-header"><div><h2 class="section-title">Daftar kategori</h2><p class="section-subtitle">{{ $categories->total() }} kategori koleksi</p></div></div>
        <div class="panel-body"><div class="table-scroll"><table class="data-table"><thead><tr><th>Kategori</th><th>Deskripsi</th><th>Jumlah buku</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($categories as $category)
                <tr><td><a class="cell-title" href="{{ route('categories.show', $category) }}">{{ $category->nama_category }}</a></td><td>{{ \Illuminate\Support\Str::limit($category->deskripsi ?: '—', 85) }}</td><td><span class="badge badge-gold">{{ $category->books_count }} buku</span></td><td><div class="inline-actions"><a class="button button-light button-small" href="{{ route('categories.show', $category) }}">Detail</a><a class="button button-light button-small" href="{{ route('categories.edit', $category) }}">Edit</a><form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form></div></td></tr>
            @empty
                <tr><td colspan="4"><div class="empty-state"><strong>Belum ada kategori</strong>Buat kategori untuk mengorganisasi katalog buku.</div></td></tr>
            @endforelse
        </tbody></table></div>@if($categories->hasPages())<div class="pagination-wrap"><span>{{ $categories->total() }} kategori</span>{{ $categories->links() }}</div>@endif</div>
    </section>
@endsection