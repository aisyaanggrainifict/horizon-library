@extends('layouts.app')
@section('title', 'Tambah Peminjaman')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Sirkulasi koleksi</span><h1>Peminjaman Baru</h1><p>Catat peminjam dan buku yang dipinjam.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('borrowings.store') }}">@csrf
        <div class="form-grid">
            <div class="field field-wide"><label for="id_user">Peminjam</label><select id="id_user" name="id_user" required><option value="">Pilih peminjam</option>@foreach($users as $user)<option value="{{ $user->id_user }}" @selected(old('id_user') == $user->id_user)>{{ $user->nama }} · {{ $user->email }}</option>@endforeach</select>@error('id_user')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="id_book">Buku</label><select id="id_book" name="id_book" required><option value="">Pilih buku</option>@foreach($books as $book)<option value="{{ $book->id_book }}" @selected(old('id_book') == $book->id_book)>{{ $book->judul }} · stok {{ $book->stok }}</option>@endforeach</select>@error('id_book')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="jumlah">Jumlah</label><input id="jumlah" name="jumlah" type="number" min="1" value="{{ old('jumlah', 1) }}" required>@error('jumlah')<span class="field-error">{{ $message }}</span>@enderror</div>
        </div>
        @if($books->isEmpty())<p class="notice">Tidak ada buku dengan stok tersedia saat ini.</p>@endif
        <p class="form-hint">Tanggal pinjam dicatat hari ini dan jatuh tempo otomatis tujuh hari kemudian.</p>
        <div class="form-actions"><a class="button button-light" href="{{ route('borrowings.index') }}">Batal</a><button class="button button-gold" type="submit" @disabled($books->isEmpty())>Simpan Peminjaman</button></div>
    </form></section>
@endsection