@extends('layouts.app')
@section('title', 'Denda')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Sirkulasi koleksi</span><h1>Denda</h1><p>Denda dihitung dari keterlambatan berdasarkan tanggal pinjam dan pengembalian yang tersimpan.</p></div></div>
    <section class="stats-grid"><div class="stat-card"><span class="stat-mark">D</span><div class="stat-label">Total denda tercatat</div><div class="stat-number">Rp{{ number_format($fineTotal, 0, ',', '.') }}</div></div></section>
    <section class="panel"><div class="panel-header"><div><h2 class="section-title">Peminjaman dengan denda</h2><p class="section-subtitle">{{ $borrowings->count() }} transaksi</p></div></div>
        <div class="panel-body"><div class="table-scroll"><table class="data-table"><thead><tr><th>Peminjam</th><th>Buku</th><th>Jatuh tempo</th><th>Hari terlambat</th><th>Jumlah</th><th>Status</th></tr></thead><tbody>
            @forelse ($borrowings as $borrowing)
                <tr><td>{{ $borrowing->user?->nama ?? '—' }}</td><td>{{ $borrowing->details->pluck('book.judul')->filter()->join(', ') ?: '—' }}</td><td>{{ $borrowing->tanggal_kembali?->format('d M Y') ?? '—' }}</td><td>{{ $borrowing->lateDays() }}</td><td>Rp{{ number_format($borrowing->fineAmount(), 0, ',', '.') }}</td><td>{{ ucfirst($borrowing->displayStatus()) }}</td></tr>
            @empty<tr><td colspan="6"><div class="empty-state"><strong>Tidak ada denda</strong>Denda keterlambatan akan tampil di sini.</div></td></tr>@endforelse
        </tbody></table></div></div>
    </section>
@endsection
