@extends('layouts.app')

@section('title', 'Ulasan Buku')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Katalog perpustakaan</span>
            <h1>Ulasan {{ $book->judul }}</h1>
        </div>
        <a class="button button-light" href="{{ route('books.show', $book) }}">Kembali ke detail</a>
    </div>

    <section class="panel form-panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Tulis ulasan Anda</h2>
                <p class="section-subtitle">Beri rating dan komentar untuk buku ini. Rata-rata rating publik: {{ number_format($averageRating, 1, ',', '.') }} / 5.</p>
            </div>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('books.reviews.store', $book) }}">
                @csrf
                <div class="field">
                    <span class="field-label">Rating bintang</span>
                    <div class="rating-options" role="radiogroup" aria-label="Rating bintang">
                        @for ($rating = 5; $rating >= 1; $rating--)
                            <label class="rating-option">
                                <input type="radio" name="rating" value="{{ $rating }}" @checked((int) old('rating', $myReview?->rating ?? 5) === $rating) required>
                                <span>{{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }} <small>{{ $rating }}</small></span>
                            </label>
                        @endfor
                    </div>
                </div>
                <div class="field">
                    <label for="komentar">Ulasan</label>
                    <textarea id="komentar" name="komentar" rows="5" placeholder="Bagikan pendapat Anda tentang buku ini..." maxlength="1000">{{ old('komentar', $myReview?->komentar) }}</textarea>
                </div>
                <button class="button button-gold" type="submit">{{ $myReview ? 'Perbarui ulasan saya' : 'Simpan ulasan' }}</button>
            </form>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Daftar ulasan</h2>
                <p class="section-subtitle">Pendapat pembaca lain · {{ $reviews->count() }} ulasan terlihat</p>
            </div>
        </div>
        <div class="panel-body">
            @forelse ($reviews as $review)
                <article class="review-row">
                    <div class="review-row-heading">
                        <div><strong>{{ $review->user?->nama ?? 'Pengguna' }}</strong><div class="review-stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</div></div>
                        <span class="cell-meta">{{ $review->created_at?->format('d M Y') ?? '-' }}</span>
                    </div>
                    @if ($review->komentar)<p>{{ $review->komentar }}</p>@endif
                </article>
            @empty
                <div class="empty-state">
                    <strong>Belum ada ulasan</strong>
                    Jadilah yang pertama memberi ulasan untuk buku ini.
                </div>
            @endforelse
        </div>
    </section>
@endsection
