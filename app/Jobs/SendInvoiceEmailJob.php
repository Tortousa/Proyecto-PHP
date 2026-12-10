<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsFailure;
use App\Mail\InvoiceMail;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

// Job en cola: envía la factura al cliente con el PDF adjunto.
// Lo usan el listener SendInvoiceToCustomer (al devolver el coche) y el comando app:resend-invoice.
class SendInvoiceEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, ReportsFailure, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function handle(): void
    {
        Mail::to($this->invoice->rental->customer)->send(new InvoiceMail($this->invoice));
    }

    protected function failureContext(): string
    {
        return __('Invoice :number for :email', ['number' => $this->invoice->number, 'email' => $this->invoice->rental?->customer?->email]);
    }
}
