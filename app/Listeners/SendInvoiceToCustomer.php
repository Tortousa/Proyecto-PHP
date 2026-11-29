<?php

namespace App\Listeners;

use App\Events\RentalReturned;
use App\Jobs\SendInvoiceEmailJob;

// Listener del evento RentalReturned: envía al cliente la factura en PDF.
// Generar el PDF es lento, por eso va a un job en cola.
class SendInvoiceToCustomer
{
    public function handle(RentalReturned $event): void
    {
        if ($event->rental->invoice) {
            SendInvoiceEmailJob::dispatch($event->rental->invoice);
        }
    }
}
