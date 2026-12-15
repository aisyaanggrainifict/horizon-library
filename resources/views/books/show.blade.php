@extends('layouts.app')
@section('title', 'Detail Buku')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Katalog perpustakaan · {{ $book->book_type === 'digital' ? 'Buku digital' : 'Buku fisik' }}</span><h1>{{ $book->judul }}</h1><p>{{ $book->penulis }}</p></div><a class="button button-light" href="{{ route('books.index', request()->only(['q', 'category', 'type'])) }}">Kembali ke Buku</a></div>
    <section class="panel form-panel">
        <p class="book-detail-description">{{ $book->deskripsi ?: 'Deskripsi buku belum tersedia.' }}</p>
        <div class="detail-grid">
            <div class="detail-item"><div class="detail-label">Judul</div><div class="detail-value">{{ $book->judul }}</div></div>
            <div class="detail-item"><div class="detail-label">Penulis</div><div class="detail-value">{{ $book->penulis }}</div></div>
            <div class="detail-item"><div class="detail-label">Kategori</div><div class="detail-value">{{ $book->category?->nama_category ?? '—' }}</div></div>
            <div class="detail-item"><div class="detail-label">Penerbit</div><div class="detail-value">{{ $book->penerbit ?: '—' }}</div></div>
            <div class="detail-item"><div class="detail-label">Tahun terbit</div><div class="detail-value">{{ $book->tahun_terbit ?: '—' }}</div></div>
            <div class="detail-item"><div class="detail-label">ISBN</div><div class="detail-value">{{ $book->isbn ?: '—' }}</div></div>
            @if ($book->book_type === 'fisik')
                <div class="detail-item"><div class="detail-label">Stok tersedia</div><div class="detail-value">{{ $book->stok }}</div></div>
            @else
                <div class="detail-item"><div class="detail-label">Jenis koleksi</div><div class="detail-value">Buku digital</div></div>
            @endif
        </div>
        <div class="review-summary">
            <span class="review-stars" aria-label="Rata-rata {{ $averageRating }} dari 5 bintang">{{ str_repeat('★', (int) round($averageRating)) }}{{ str_repeat('☆', 5 - (int) round($averageRating)) }}</span>
            <strong>{{ number_format($averageRating, 1, ',', '.') }} / 5</strong>
            <span>{{ $reviewCount }} ulasan terlihat</span>
        </div>
        <div class="detail-actions">
            <a class="button button-gold" href="{{ route('books.read', ['book' => $book] + request()->only(['q', 'category', 'type'])) }}">Baca Buku</a>
            @if ($book->book_type === 'fisik' && auth()->user()->role !== 'admin')
                @if ($book->stok > 0)
                    <form method="POST" action="{{ route('books.borrow', $book) }}">
                        @csrf
                        <button class="button button-gold" type="submit">Pinjam Buku</button>
                    </form>
                @else
                    <span class="access-unavailable">Stok buku sedang tidak tersedia.</span>
                @endif
            @endif
            <a class="button button-light" href="{{ route('books.reviews', $book) }}">Ulasan &amp; Rating</a>
            @if (auth()->user()->role !== 'admin')
                <form method="POST" action="{{ route('books.favorite', $book) }}">
                    @csrf
                    <button class="button button-light" type="submit">{{ $isFavorite ? 'Hapus dari Favorit' : 'Tambah ke Favorit' }}</button>
                </form>
            @endif
        </div>
    </section>
    <section class="panel">
        <div class="panel-header"><div><h2 class="section-title">Rating dan komentar</h2><p class="section-subtitle">Ulasan yang ditampilkan dari pembaca</p></div></div>
        <div class="panel-body">
            @forelse ($visibleReviews as $review)
                <article class="review-row">
                    <div class="review-row-heading"><strong>{{ $review->user?->nama ?? 'Pengguna' }}</strong><span class="review-stars" aria-label="{{ $review->rating }} dari 5 bintang">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span></div>
                    <span class="cell-meta">{{ $review->created_at?->format('d M Y') ?? '—' }}</span>
                    @if ($review->komentar)<p>{{ $review->komentar }}</p>@endif
                </article>
            @empty
                <div class="empty-state"><strong>Belum ada ulasan</strong>Ulasan pembaca akan tampil di sini.</div>
            @endforelse
        </div>
    </section>
@endsection