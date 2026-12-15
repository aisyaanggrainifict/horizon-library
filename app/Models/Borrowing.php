<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Borrowing extends Model
{
    protected $table = 'borrowings';
    protected $primaryKey = 'id_borrowing';

    protected $fillable = [
        'id_user',
        'tanggal_pinjam',
        'tanggal_kembali',
        'returned_at',
        'status',
    ];

    protected $casts = [
        'tanggal_pinjam' => 'date',
        'tanggal_kembali' => 'date',
        'returned_at' => 'date',
        'fine_reminder_sent_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function details(): HasMany
    {
        return $this->hasMany(BorrowingDetail::class, 'id_borrowing', 'id_borrowing');
    }

    public function displayStatus(): string
    {
        if ($this->returned_at !== null || $this->status === 'dikembalikan') {
            return 'dikembalikan';
        }

        if ($this->tanggal_kembali && $this->tanggal_kembali->isBefore(today())) {
            return 'terlambat';
        }

        return $this->status === 'terlambat' ? 'terlambat' : 'dipinjam';
    }

    public function lateDays(): int
    {
        if (!$this->tanggal_kembali) {
            return 0;
        }

        $dueDate = $this->tanggal_kembali->copy()->startOfDay();
        $endDate = ($this->returned_at?->copy() ?? today())->startOfDay();

        return $endDate->greaterThan($dueDate) ? (int) $dueDate->diffInDays($endDate) : 0;
    }

    public function fineAmount(): int
    {
        return $this->lateDays() * 1000;
    }
}