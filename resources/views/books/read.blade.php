@extends('layouts.app')

@section('title', 'Baca Buku')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">{{ $learningGuide ? 'Panduan belajar · Materi orisinal' : 'Koleksi digital · '.($book->category?->nama_category ?? 'Buku') }}</span>
            <h1>{{ $book->judul }}</h1>
            <p>{{ $book->penulis }}@if ($book->deskripsi) · {{ $book->deskripsi }}@endif</p>
        </div>
        <a class="button button-light" href="{{ route('books.show', $book) }}">Kembali ke detail buku</a>
    </div>

    <section class="panel reader-panel">
        <div class="reader-toolbar">
            <div>
                <strong>{{ $uploadedPdfPath || $book->digital_pdf_url ? 'Pembaca PDF' : ($learningGuide ? 'Panduan belajar' : ($localDocumentExists ? 'Pembaca dokumen digital' : 'Buka sumber buku')) }}</strong>
                <span>{{ $learningGuide ? 'Materi belajar orisinal dari perpustakaan, bukan salinan isi buku cetak.' : ($uploadedPdfPath ? 'PDF buku yang disimpan pada katalog.' : ($book->digital_pdf_url ? 'PDF dari sumber yang tercatat pada katalog.' : 'Buku dibaca melalui sumber yang tercatat pada katalog.')) }}</span>
            </div>
            @if ($uploadedPdfPath)
                <a class="button button-gold" href="{{ $uploadedPdfUrl }}" target="_blank" rel="noopener noreferrer">Buka PDF di tab baru</a>
            @elseif ($book->digital_pdf_url)
                <a class="button button-gold" href="{{ $book->digital_pdf_url }}" target="_blank" rel="noopener noreferrer">Unduh PDF</a>
            @endif
        </div>

        @if ($uploadedPdfPath)
            <iframe class="book-pdf-viewer" src="{{ $uploadedPdfUrl }}" title="Isi buku {{ $book->judul }}" loading="lazy"></iframe>
            <p class="reader-note">PDF resmi yang diunggah ke katalog. <a class="text-link" href="{{ $uploadedPdfUrl }}" target="_blank" rel="noopener noreferrer">Buka PDF di tab baru</a>.</p>
        @elseif ($book->digital_pdf_url)
            <iframe class="book-pdf-viewer" src="{{ $book->digital_pdf_url }}" title="PDF {{ $book->judul }}" loading="lazy"></iframe>
            <p class="reader-note">Jika PDF tidak tampil di dalam halaman, <a class="text-link" href="{{ $book->digital_pdf_url }}" target="_blank" rel="noopener noreferrer">buka PDF di tab baru</a>.</p>
        @elseif ($learningGuide)
            @include('books.reading-guides.'.$learningGuide)
        @elseif ($isLocalDocument && $localDocumentExists)
            <iframe class="book-pdf-viewer" src="{{ $book->digital_read_url }}" title="Isi buku {{ $book->judul }}" loading="lazy"></iframe>
        @elseif ($isExternalReadUrl)
            <div class="reader-external">
                <span class="reader-external-mark" aria-hidden="true">↗</span>
                <h2>Buku tersedia di situs penyedia</h2>
                <p>Isi buku dibuka melalui sumber digital HTTPS yang tercatat pada katalog.</p>
                <a class="button button-gold" href="{{ $book->digital_read_url }}" target="_blank" rel="noopener noreferrer">Buka Buku Digital</a>
            </div>
        @else
            <div class="reader-external">
                <span class="reader-external-mark" aria-hidden="true">i</span>
                <h2>Isi digital buku belum tersedia</h2>
                <p>Belum ada file atau sumber digital yang dapat dibuka untuk buku ini.</p>
                <a class="button button-light" href="{{ route('books.show', $book) }}">Kembali ke detail buku</a>
            </div>
        @endif
    </section>
@endsection
