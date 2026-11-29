<?php

namespace App\Events;

use App\Models\Rental;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// El personal ha confirmado o rechazado una solicitud. Lo escucha NotifyCustomerOfRentalDecision (aviso al cliente).
// Lo dispara RentalService cuando la operación ya está guardada.
class RentalDecided
{
    use Dispatchable, SerializesModels;

    public function __construct(public Rental $rental) {}
}
