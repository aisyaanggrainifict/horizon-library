<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReview extends Model
{
    protected $table = 'book_reviews';
    protected $primaryKey = 'id_review';

    protected $fillable = [
        'id_book',
        'id_user',
        'rating',
        'komentar',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean'];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'id_book', 'id_book');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
