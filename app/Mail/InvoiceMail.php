<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Factura de un alquiler terminado, con el PDF adjunto (lo genera PdfService::invoice).
class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Your invoice :number', ['number' => $this->invoice->number]) . ' — Segunda Marcha',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice',
            with: ['rental' => $this->invoice->rental],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => app(PdfService::class)->invoice($this->invoice), $this->invoice->number . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
