<?php

namespace App\Mail;

use App\Models\Rental;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Recordatorio al cliente el día antes de recoger el vehículo (lo envía el comando rentals:send-reminders).
class RentalReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Rental $rental) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Tomorrow you pick up your :car', ['car' => $this->rental->car->maker->name . ' ' . $this->rental->car->model->name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rental-reminder',
        );
    }
}
