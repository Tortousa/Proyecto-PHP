<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factura coherente con su reserva: total = total_price de la reserva (IVA incluido).
 *
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rental_id' => Rental::factory()->status('completed'),
            'issued_at' => now()->toDateString(),
            'tax_rate'  => Invoice::DEFAULT_TAX_RATE,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Invoice $invoice) {
            $total = round((float) $invoice->rental->total_price, 2);
            $base  = round($total / (1 + (float) $invoice->tax_rate / 100), 2);

            $invoice->number      ??= Invoice::nextNumber();
            $invoice->total       ??= $total;
            $invoice->base_amount ??= $base;
            $invoice->tax_amount  ??= round($total - $base, 2);
        });
    }
}
