<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Aviso al administrador: un envío en cola ha fallado tras agotar sus reintentos.
// Se envía al momento (no en cola) desde ReportsFailure::failed().
class JobFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $job,
        public string $error,
        public string $context,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Failed delivery: :job', ['job' => $this->job]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.job-failed',
        );
    }
}
