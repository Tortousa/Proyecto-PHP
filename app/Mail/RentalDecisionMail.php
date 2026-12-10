<?php

namespace App\Mail;

use App\Models\Rental;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Aviso al cliente con la respuesta a su solicitud (confirmada o rechazada).
class RentalDecisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Rental $rental) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->rental->status === 'confirmed'
                ? __('Your rental is confirmed') . ' — ' . $this->rental->car->maker->name . ' ' . $this->rental->car->model->name
                : __('Your rental request could not be confirmed'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rental-decision',
        );
    }
}
