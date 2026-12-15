@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-banner">
        <div><span class="eyebrow banner-kicker">Pusat koleksi kampus</span><h1>LIBRARY</h1><p>Jelajahi koleksi, kelola sirkulasi, dan dukung perjalanan belajar kampus dalam satu ruang.</p></div>
        <div class="banner-stamp" aria-hidden="true">LEARN<br>·<br>GROW</div>
    </section>

    <section class="stats-grid" aria-label="Statistik perpustakaan">
        <a class="stat-card" href="{{ route('books.index') }}"><span class="stat-mark">B</span><div class="stat-label">Total Buku</div><div class="stat-number">{{ number_format($stats['books']) }}</div></a>
        <a class="stat-card" href="{{ route('categories.index') }}"><span class="stat-mark">K</span><div class="stat-label">Total Kategori</div><div class="stat-number">{{ number_format($stats['categories']) }}</div></a>
        <a class="stat-card" href="{{ route('admin.users.index') }}"><span class="stat-mark">U</span><div class="stat-label">Total Pengguna</div><div class="stat-number">{{ number_format($stats['users']) }}</div></a>
        <a class="stat-card" href="{{ route('borrowings.index') }}"><span class="stat-mark">P</span><div class="stat-label">Total Peminjaman</div><div class="stat-number">{{ number_format($stats['borrowings']) }}</div></a>
        <a class="stat-card" href="{{ route('returns.index') }}"><span class="stat-mark">K</span><div class="stat-label">Total Pengembalian</div><div class="stat-number">{{ number_format($stats['returns']) }}</div></a>
        <a class="stat-card" href="{{ route('borrowings.index') }}"><span class="stat-mark">A</span><div class="stat-label">Sedang Dipinjam</div><div class="stat-number">{{ number_format($stats['active']) }}</div></a>
        <a class="stat-card" href="{{ route('admin.fines.index') }}"><span class="stat-mark">D</span><div class="stat-label">Total Denda</div><div class="stat-number">Rp{{ number_format($stats['fines'], 0, ',', '.') }}</div></a>
        <a class="stat-card" href="{{ route('guestbook.index') }}"><span class="stat-mark">T</span><div class="stat-label">Kunjungan Buku Tamu</div><div class="stat-number">{{ number_format($stats['visits']) }}</div></a>
    </section>

    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-header"><div><h2 class="section-title">Buku terbaru</h2><p class="section-subtitle">Koleksi yang terakhir dicatat</p></div><a class="text-link" href="{{ route('books.index') }}">Semua buku &rarr;</a></div>
            <div class="table-scroll"><table class="data-table">
                <thead><tr><th>Judul</th><th>Kategori</th><th>Stok</th></tr></thead>
                <tbody>
                @forelse ($recentBooks as $book)
                    <tr><td><a class="cell-title" href="{{ route('books.show', $book) }}">{{ $book->judul }}</a><span class="cell-meta">{{ $book->penulis }}</span></td><td>{{ $book->category?->nama_category ?? 'Tanpa kategori' }}</td><td><span class="badge {{ $book->stok > 0 ? 'badge-green' : 'badge-red' }}">{{ $book->stok }} tersedia</span></td></tr>
                @empty
                    <tr><td colspan="3"><div class="empty-state"><strong>Belum ada koleksi</strong>Tambahkan buku pertama untuk mulai mengisi katalog.</div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>

        <section class="panel">
            <div class="panel-header"><div><h2 class="section-title">Aktivitas transaksi terbaru</h2><p class="section-subtitle">Peminjaman dan pengembalian terakhir</p></div><a class="text-link" href="{{ route('borrowings.index') }}">Semua peminjaman &rarr;</a></div>
            <div class="panel-body">
                @forelse ($recentBorrowings as $borrowing)
                    <div class="activity-row">
                        <div><a class="cell-title" href="{{ route('borrowings.show', $borrowing) }}">{{ $borrowing->user?->nama ?? 'Pengguna tidak tersedia' }}</a><span class="cell-meta">{{ $borrowing->details->pluck('book.judul')->filter()->join(', ') ?: 'Rincian buku tidak tersedia' }}</span></div>
                        <div class="activity-meta"><span class="badge {{ $borrowing->displayStatus() === 'dikembalikan' ? 'badge-green' : 'badge-gold' }}">{{ ucfirst($borrowing->displayStatus()) }}</span><span class="cell-meta">{{ $borrowing->tanggal_pinjam?->format('d M Y') ?? '-' }}</span></div>
                    </div>
                @empty
                    <div class="empty-state"><strong>Belum ada peminjaman</strong>Transaksi baru akan muncul di sini.</div>
                @endforelse
            </div>
        </section>
        <section class="panel">
            <div class="panel-header"><div><h2 class="section-title">Kunjungan Buku Tamu terbaru</h2><p class="section-subtitle">Kedatangan yang tercatat</p></div><a class="text-link" href="{{ route('guestbook.index') }}">Semua kunjungan &rarr;</a></div>
            <div class="panel-body">
                @forelse ($recentVisits as $visit)
                    <div class="activity-row"><div><strong class="cell-title">{{ $visit->user?->nama ?? 'Akun tidak tersedia' }}</strong><span class="cell-meta">{{ $visit->visited_at?->translatedFormat('d M Y · H:i') ?? '—' }}</span></div></div>
                @empty
                    <div class="empty-state"><strong>Belum ada kunjungan</strong>Kunjungan yang dikonfirmasi akan tampil di sini.</div>
                @endforelse
            </div>
        </section>
        <section class="panel">
            <div class="panel-header"><div><h2 class="section-title">Rating dan komentar</h2><p class="section-subtitle">Ringkasan ulasan yang tampil pada katalog</p></div><a class="text-link" href="{{ route('admin.reviews.index') }}">Kelola ulasan &rarr;</a></div>
            <div class="panel-body"><div class="detail-grid"><div class="detail-item"><div class="detail-label">Rating rata-rata</div><div class="detail-value">{{ number_format($reviewSummary['average'], 1, ',', '.') }} / 5</div></div><div class="detail-item"><div class="detail-label">Jumlah ulasan terlihat</div><div class="detail-value">{{ number_format($reviewSummary['count']) }}</div></div></div></div>
        </section>
    </div>
@endsection