<?php

namespace Tests\Unit;

use App\Models\Borrowing;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BorrowingTest extends TestCase
{
    public function test_on_time_borrowing_has_no_late_status_or_fine(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18'));
        $borrowing = new Borrowing([
            'tanggal_kembali' => '2026-11-19',
            'status' => 'dipinjam',
        ]);

        $this->assertSame('dipinjam', $borrowing->displayStatus());
        $this->assertSame(0, $borrowing->lateDays());
        $this->assertSame(0, $borrowing->fineAmount());
    }

    public function test_unreturned_overdue_borrowing_calculates_late_days_and_fine(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18'));
        $borrowing = new Borrowing([
            'tanggal_kembali' => '2026-11-15',
            'status' => 'dipinjam',
        ]);

        $this->assertSame('terlambat', $borrowing->displayStatus());
        $this->assertSame(3, $borrowing->lateDays());
        $this->assertSame(3000, $borrowing->fineAmount());
    }

    public function test_returned_borrowing_uses_return_date_for_late_days(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18'));
        $borrowing = new Borrowing([
            'tanggal_kembali' => '2026-11-15',
            'returned_at' => '2026-11-17',
            'status' => 'dikembalikan',
        ]);

        $this->assertSame('dikembalikan', $borrowing->displayStatus());
        $this->assertSame(2, $borrowing->lateDays());
        $this->assertSame(2000, $borrowing->fineAmount());
    }
}
