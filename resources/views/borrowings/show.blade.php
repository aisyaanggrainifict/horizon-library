@extends('layouts.app')
@section('title', 'Detail Peminjaman')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Sirkulasi koleksi</span><h1>Detail Peminjaman</h1><p>Transaksi #{{ $borrowing->id_borrowing }}</p></div><a class="button button-light" href="{{ route('borrowings.index') }}">Kembali ke Peminjaman</a></div>
    <section class="panel form-panel"><div class="detail-grid">
        <div class="detail-item"><div class="detail-label">Peminjam</div><div class="detail-value">{{ $borrowing->user?->nama ?? '—' }}</div></div><div class="detail-item"><div class="detail-label">Status</div><div class="detail-value">{{ ucfirst($borrowing->displayStatus()) }}</div></div>
        <div class="detail-item"><div class="detail-label">Tanggal pinjam</div><div class="detail-value">{{ $borrowing->tanggal_pinjam?->format('d M Y') ?? '—' }}</div></div><div class="detail-item"><div class="detail-label">Jatuh tempo</div><div class="detail-value">{{ $borrowing->tanggal_kembali?->format('d M Y') ?? '—' }}</div></div>
        <div class="detail-item"><div class="detail-label">Tanggal dikembalikan</div><div class="detail-value">{{ $borrowing->returned_at?->format('d M Y') ?? 'Belum dikembalikan' }}</div></div><div class="detail-item"><div class="detail-label">Denda</div><div class="detail-value">Rp{{ number_format($borrowing->fineAmount(), 0, ',', '.') }} ({{ $borrowing->lateDays() }} hari)</div></div>
    </div>
    <div style="margin-top:22px"><h2 class="section-title">Buku yang dipinjam</h2><div class="table-scroll"><table class="data-table"><thead><tr><th>Buku</th><th>Penulis</th><th>Jumlah</th><th>Status item</th></tr></thead><tbody>@forelse($borrowing->details as $detail)<tr><td>{{ $detail->book?->judul ?? 'Buku tidak tersedia' }}</td><td>{{ $detail->book?->penulis ?? '—' }}</td><td>{{ $detail->jumlah }}</td><td>{{ ucfirst($detail->status) }}</td></tr>@empty<tr><td colspan="4">Tidak ada rincian buku.</td></tr>@endforelse</tbody></table></div></div>
    <div class="detail-actions">
        @if (auth()->user()->role === 'admin')
            <a class="button button-gold" href="{{ route('borrowings.edit', $borrowing) }}">Perbarui Status</a>
            <form method="POST" action="{{ route('borrowings.destroy', $borrowing) }}" onsubmit="return confirm('Hapus transaksi peminjaman ini?')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Hapus Peminjaman</button></form>
        @elseif ($borrowing->returned_at === null && $borrowing->status !== 'dikembalikan')
            <form method="POST" action="{{ route('borrowings.return', $borrowing) }}" onsubmit="return confirm('Kembalikan buku ini?')">@csrf<button class="button button-gold" type="submit">Kembalikan Buku</button></form>
        @endif
    </div></section>
@endsection