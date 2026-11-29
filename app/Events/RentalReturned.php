<?php

namespace App\Events;

use App\Models\Rental;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Se ha devuelto el vehículo y se ha emitido la factura. Lo escucha SendInvoiceToCustomer (factura en PDF al cliente).
// Lo dispara RentalService cuando la operación ya está guardada.
class RentalReturned
{
    use Dispatchable, SerializesModels;

    public function __construct(public Rental $rental) {}
}
