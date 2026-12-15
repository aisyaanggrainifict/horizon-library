<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestbookVisit extends Model
{
    protected $table = 'guestbook_visits';
    protected $primaryKey = 'id_visit';

    protected $fillable = [
        'id_user',
        'visited_at',
    ];

    protected function casts(): array
    {
        return ['visited_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
