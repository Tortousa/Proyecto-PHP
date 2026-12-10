<?php

namespace App\Mail;

use App\Models\Rental;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Aviso al personal de la sucursal de recogida: hay una nueva solicitud de reserva pendiente de confirmar.
class RentalRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Rental $rental) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('New rental request') . ' — ' . $this->rental->car->maker->name . ' ' . $this->rental->car->model->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rental-requested',
        );
    }
}
