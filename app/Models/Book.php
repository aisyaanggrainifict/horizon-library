<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    protected $table = 'books';

    protected $primaryKey = 'id_book';

    protected $fillable = [
        'id_category',
        'judul',
        'penulis',
        'penerbit',
        'tahun_terbit',
        'isbn',
        'stok',
        'book_type',
        'cover_path',
        'deskripsi',
        'digital_read_url',
        'digital_pdf_url',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'id_category', 'id_category');
    }

    public function borrowingDetails(): HasMany
    {
        return $this->hasMany(BorrowingDetail::class, 'id_book', 'id_book');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(BookReview::class, 'id_book', 'id_book');
    }

    public function hasReadableDigitalContent(): bool
    {
        if ($this->book_type !== 'digital') {
            return false;
        }

        if (is_string($this->digital_pdf_url)
            && filter_var($this->digital_pdf_url, FILTER_VALIDATE_URL) !== false
            && parse_url($this->digital_pdf_url, PHP_URL_SCHEME) === 'https') {
            return true;
        }

        if (! is_string($this->digital_read_url)) {
            return false;
        }

        if (preg_match('#^/digital-books/[a-z0-9-]+\.html$#D', $this->digital_read_url) === 1) {
            return is_file(public_path(ltrim($this->digital_read_url, '/')));
        }

        return filter_var($this->digital_read_url, FILTER_VALIDATE_URL) !== false
            && parse_url($this->digital_read_url, PHP_URL_SCHEME) === 'https';
    }

    public function uploadedPdfPath(): ?string
    {
        $path = $this->digital_pdf_url;

        if (! is_string($path)
            || preg_match('#^books/[A-Za-z0-9._-]+\.pdf$#D', $path) !== 1
            || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return $path;
    }

    public function hasReadableBookContent(): bool
    {
        return $this->uploadedPdfPath() !== null
            || $this->hasReadableDigitalContent()
            || $this->readingGuideKey() !== null;
    }

    public function readingGuideKey(): ?string
    {
        $guide = match ($this->judul) {
            'Dasar-Dasar Pemrograman' => 'dasar-dasar-pemrograman',
            'Belajar Database PostgreSQL' => 'belajar-database-postgresql',
            'Pengantar Pendidikan' => 'pengantar-pendidikan',
            default => 'panduan-umum',
        };

        return $guide !== null && is_file(resource_path('views/books/reading-guides/'.$guide.'.blade.php'))
            ? $guide
            : null;
    }
}
