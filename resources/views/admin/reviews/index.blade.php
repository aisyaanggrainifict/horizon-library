@extends('layouts.app')
@section('title', 'Rating dan Komentar')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Moderasi katalog</span><h1>Rating dan Komentar</h1><p>Semua ulasan yang tersimpan. Komentar tersembunyi tidak tampil pada katalog pengguna.</p></div></div>
    <section class="panel"><div class="panel-header"><div><h2 class="section-title">Ulasan buku</h2><p class="section-subtitle">{{ $reviews->total() }} ulasan</p></div></div>
        <div class="panel-body"><div class="table-scroll"><table class="data-table"><thead><tr><th>Buku</th><th>Pengguna</th><th>Rating</th><th>Komentar</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($reviews as $review)
                <tr><td>{{ $review->book?->judul ?? 'Buku tidak tersedia' }}</td><td>{{ $review->user?->nama ?? 'Pengguna' }}</td><td>{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td><td>{{ $review->komentar ?: '—' }}</td><td>{{ $review->is_hidden ? 'Disembunyikan' : 'Ditampilkan' }}</td><td><form method="POST" action="{{ route('admin.reviews.visibility', $review) }}">@csrf @method('PATCH')<button class="button button-light button-small" type="submit">{{ $review->is_hidden ? 'Tampilkan' : 'Sembunyikan' }}</button></form></td></tr>
            @empty<tr><td colspan="6"><div class="empty-state"><strong>Belum ada rating atau komentar</strong>Ulasan yang dikirim pengguna akan tampil di sini.</div></td></tr>@endforelse
        </tbody></table></div>@if ($reviews->hasPages())<div class="pagination-wrap">{{ $reviews->links() }}</div>@endif</div>
    </section>
@endsection
