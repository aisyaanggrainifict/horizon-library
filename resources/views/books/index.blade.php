@extends('layouts.app')

@section('title', 'Data Buku')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Katalog perpustakaan</span>
            <h1>Data Buku</h1>
            <p>Jelajahi koleksi fisik dan sumber belajar digital LIBRARY.</p>
        </div>
    </div>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Katalog</h2>
                <p class="section-subtitle">{{ $books->total() }} judul ditemukan</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="toolbar">
                <form class="filter-form book-filter-form" method="GET" action="{{ route('books.index') }}">
                    <div class="filter-search">
                        <label class="field" for="book-search">
                            <span>Cari buku</span>
                            <input id="book-search" name="q" type="search" value="{{ request('q') }}" placeholder="Judul, penulis, kategori, ISBN...">
                        </label>
                    </div>
                    <div class="filter-select">
                        <label class="field" for="book-type">
                            <span>Jenis koleksi</span>
                            <select id="book-type" name="type">
                                <option value="">Semua buku</option>
                                <option value="fisik" @selected(request('type') === 'fisik')>Buku fisik</option>
                                <option value="digital" @selected(request('type') === 'digital')>Buku digital</option>
                            </select>
                        </label>
                    </div>
                    <div class="filter-select">
                        <label class="field" for="book-category">
                            <span>Kategori</span>
                            <select id="book-category" name="category">
                                <option value="">Semua kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id_category }}" @selected(request('category') == $category->id_category)>{{ $category->nama_category }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <button class="button button-light" type="submit">Terapkan</button>
                    @if (request()->hasAny(['q', 'category', 'type']))
                        <a class="button button-light" href="{{ route('books.index') }}">Reset</a>
                    @endif
                </form>
            </div>

            <div class="book-grid">
                @forelse ($books as $book)
                    <article class="book-card">
                        <a class="book-cover-frame cover-tone-{{ ($book->id_book % 5) + 1 }}" href="{{ route('books.show', $book) }}" aria-label="Lihat detail buku {{ $book->judul }}">
                            <div class="book-cover-illustration" aria-hidden="true">
                                <span class="cover-brand">LIBRARY</span>
                                <span class="cover-rule"></span>
                                <strong>{{ $book->judul }}</strong>
                                <span class="cover-author">{{ $book->penulis }}</span>
                                <span class="cover-category">{{ $book->category?->nama_category ?? 'Koleksi' }}</span>
                            </div>
                            @if ($book->cover_path)
                                <img class="book-cover-image" src="{{ asset('storage/' . ltrim($book->cover_path, '/')) }}" alt="Sampul buku {{ $book->judul }}" loading="lazy" onerror="this.remove();">
                            @elseif ($book->isbn)
                                <img class="book-cover-image" src="https://covers.openlibrary.org/b/isbn/{{ rawurlencode($book->isbn) }}-L.jpg?default=false" alt="Sampul edisi ISBN {{ $book->isbn }} untuk {{ $book->judul }}" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove();">
                            @endif
                            <span class="book-type-badge {{ $book->book_type === 'digital' ? 'is-digital' : '' }}">{{ $book->book_type === 'digital' ? 'Digital' : 'Fisik' }}</span>
                        </a>

                        <div class="book-card-body">
                            <div class="book-card-category">{{ $book->category?->nama_category ?? 'Tanpa kategori' }}</div>
                            <h3><a href="{{ route('books.show', $book) }}">{{ $book->judul }}</a></h3>
                            <p class="book-card-author">{{ $book->penulis }}</p>

                            @if ($book->book_type === 'digital')
                                <p class="book-card-description">{{ $book->deskripsi ?: 'Deskripsi buku belum tersedia.' }}</p>
                                <div class="book-card-actions">
                                    <span class="stock-indicator is-available">{{ $book->hasReadableDigitalContent() || $book->uploadedPdfPath() ? 'Sumber baca tersedia' : 'Panduan baca tersedia' }}</span>
                                    <a class="button button-gold button-small" href="{{ route('books.read', $book) }}">Baca Buku</a>
                                    <a class="text-link" href="{{ route('books.show', $book) }}">Detail</a>
                                </div>
                            @else
                                <div class="book-card-meta">
                                    <span>{{ $book->penerbit ?: 'Penerbit belum dicatat' }}</span>
                                    <span>{{ $book->tahun_terbit ?: 'Tahun belum dicatat' }}</span>
                                </div>
                                <div class="book-card-actions">
                                    <span class="stock-indicator {{ $book->stok > 0 ? 'is-available' : 'is-unavailable' }}">
                                        <span aria-hidden="true"></span>
                                        Stok {{ $book->stok }}
                                    </span>
                                    <span class="stock-indicator is-available">Panduan baca tersedia</span>
                                    <a class="button button-gold button-small" href="{{ route('books.read', $book) }}">Baca Buku</a>
                                    <a class="text-link" href="{{ route('books.show', $book) }}">Detail buku</a>
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="empty-state book-empty-state">
                        <strong>Buku tidak ditemukan</strong>
                        Coba ubah kata kunci atau filter katalog.
                    </div>
                @endforelse
            </div>

            @if ($books->hasPages())
                <div class="pagination-wrap">
                    <span>Menampilkan {{ $books->firstItem() }}–{{ $books->lastItem() }} dari {{ $books->total() }}</span>
                    {{ $books->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
