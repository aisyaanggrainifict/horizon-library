<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FavoriteBook extends Model
{
    protected $table = 'book_favorites';
    protected $primaryKey = 'id_favorite';

    protected $fillable = [
        'id_user',
        'id_book',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'id_book', 'id_book');
    }
}
