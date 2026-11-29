<?php

namespace App\Console\Commands;

use App\Jobs\SendInvoiceEmailJob;
use App\Models\Invoice;
use Illuminate\Console\Command;

// Vuelve a enviar una factura al cliente (por ejemplo, si dice que no le llegó).
// Reutiliza el mismo job en cola que el envío automático tras la devolución.
class ResendInvoice extends Command
{
    protected $signature = 'app:resend-invoice {number : Número de factura (FAC-2026-000001)}';
    protected $description = 'Reenvía por email una factura con su PDF adjunto';

    public function handle(): int
    {
        $invoice = Invoice::with('rental.customer')->where('number', $this->argument('number'))->first();

        if (!$invoice) {
            $this->error("No existe la factura {$this->argument('number')}.");

            return self::FAILURE;
        }

        SendInvoiceEmailJob::dispatch($invoice);
        $this->info("Factura {$invoice->number} encolada para {$invoice->rental->customer->email}.");

        return self::SUCCESS;
    }
}
