@extends('layouts.app')
@section('title', 'Perbarui Peminjaman')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Sirkulasi koleksi</span><h1>Perbarui Status</h1><p>{{ $borrowing->user?->nama ?? 'Peminjam' }} · {{ $borrowing->tanggal_pinjam?->format('d M Y') ?? '—' }}</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('borrowings.update', $borrowing) }}">@csrf @method('PUT')
        <div class="field"><label for="status">Status peminjaman</label><select id="status" name="status" required @disabled($borrowing->returned_at !== null)>@foreach(['dipinjam' => 'Dipinjam', 'dikembalikan' => 'Dikembalikan', 'terlambat' => 'Terlambat'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $borrowing->displayStatus()) === $value)>{{ $label }}</option>@endforeach</select>@error('status')<span class="field-error">{{ $message }}</span>@enderror</div>
        <p class="form-hint">Pengembalian mencatat tanggal hari ini dan mengembalikan stok. Denda dihitung otomatis Rp1.000 per hari setelah jatuh tempo (saat ini: Rp{{ number_format($borrowing->fineAmount(), 0, ',', '.') }}).</p>
        <div class="form-actions"><a class="button button-light" href="{{ route('borrowings.show', $borrowing) }}">Batal</a><button class="button button-gold" type="submit" @disabled($borrowing->returned_at !== null)>Simpan Status</button></div>
    </form></section>
@endsection