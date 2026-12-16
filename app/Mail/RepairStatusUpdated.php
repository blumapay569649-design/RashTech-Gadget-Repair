<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RepairStatusUpdated extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $firstName,
        public string $repairNo,
        public string $status,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Update on repair {$this->repairNo}",
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.repair-status-updated',
        );
    }
}
