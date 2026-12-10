<?php

namespace App\Console\Commands;

use App\Jobs\SendInvoiceEmailJob;
use App\Models\Invoice;
use Illuminate\Console\Command;

// Vuelve a enviar una factura al cliente (por ejemplo, si dice que no le llegó).
// Reutiliza el mismo job en cola que el envío automático tras la devolución.
class ResendInvoice extends Command
{
    protected $signature = 'app:resend-invoice {number : Invoice number (FAC-2026-000001)}';
    protected $description = 'Emails an invoice again with its PDF attached';

    public function handle(): int
    {
        $invoice = Invoice::with('rental.customer')->where('number', $this->argument('number'))->first();

        if (!$invoice) {
            $this->error(__('Invoice :number does not exist.', ['number' => $this->argument('number')]));

            return self::FAILURE;
        }

        SendInvoiceEmailJob::dispatch($invoice);
        $this->info(__('Invoice :number queued for :email.', ['number' => $invoice->number, 'email' => $invoice->rental->customer->email]));

        return self::SUCCESS;
    }
}
