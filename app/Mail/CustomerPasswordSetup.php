<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerPasswordSetup extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $firstName, public string $setupUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Set up your RashTech customer account',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.customer-password-setup',
            text: 'mail.customer-password-setup-text',
        );
    }
}
