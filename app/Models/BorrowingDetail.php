<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BorrowingDetail extends Model
{
    protected $table = 'borrowing_details';
    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'id_borrowing',
        'id_book',
        'jumlah',
        'status',
    ];

    public function borrowing(): BelongsTo
    {
        return $this->belongsTo(
            Borrowing::class,
            'id_borrowing',
            'id_borrowing'
        );
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(
            Book::class,
            'id_book',
            'id_book'
        );
    }
}