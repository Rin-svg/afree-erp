<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class OperationsSmokeMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly string $reference) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Afree-ERP email delivery check');
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.operations-smoke',
            with: ['reference' => $this->reference],
        );
    }
}
