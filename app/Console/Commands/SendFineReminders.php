<?php

namespace App\Console\Commands;

use App\Mail\FineReminderMail;
use App\Models\Borrowing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendFineReminders extends Command
{
    protected $signature = 'fines:send-reminders';

    protected $description = 'Kirim pengingat email untuk denda keterlambatan yang belum dibayar';

    public function handle(): int
    {
        $sent = 0;

        Borrowing::query()
            ->whereNull('fine_reminder_sent_at')
            ->orderBy('id_borrowing')
            ->chunkById(100, function ($borrowings) use (&$sent): void {
                foreach ($borrowings as $borrowing) {
                    $sent += DB::transaction(function () use ($borrowing): int {
                        $lockedBorrowing = Borrowing::query()
                            ->with(['user', 'details.book'])
                            ->lockForUpdate()
                            ->find($borrowing->id_borrowing);

                        if (! $lockedBorrowing
                            || $lockedBorrowing->fine_reminder_sent_at !== null
                            || $lockedBorrowing->fineAmount() <= 0) {
                            return 0;
                        }

                        if (! filled($lockedBorrowing->user?->email)) {
                            $this->warn("Peminjaman {$lockedBorrowing->id_borrowing} dilewati karena email pengguna kosong.");

                            return 0;
                        }

                        Mail::to($lockedBorrowing->user->email)
                            ->send(new FineReminderMail($lockedBorrowing));

                        DB::table('borrowings')
                            ->where('id_borrowing', $lockedBorrowing->id_borrowing)
                            ->update(['fine_reminder_sent_at' => now()]);

                        return 1;
                    });
                }
            }, 'id_borrowing');

        $this->info("Pengingat denda berhasil dikirim: {$sent} email.");

        return self::SUCCESS;
    }
}
