<?php

namespace App\Mail;

use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FineReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public Borrowing $borrowing;

    public array $bookTitles;

    public int $amount;

    public int $lateDays;

    public function __construct(Borrowing $borrowing)
    {
        $this->borrowing = $borrowing;
        $this->bookTitles = $borrowing->details
            ->pluck('book.judul')
            ->filter()
            ->values()
            ->all();
        $this->amount = max(0, $borrowing->fineAmount());
        $this->lateDays = $borrowing->lateDays();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pengingat Denda Keterlambatan - Horizon Library',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.fine-reminder',
        );
    }
}
