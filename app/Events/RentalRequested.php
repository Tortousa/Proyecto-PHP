<?php

namespace App\Events;

use App\Models\Rental;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// El cliente ha solicitado una reserva. Lo escucha NotifyBranchOfRentalRequest (aviso al personal de la sucursal).
// Lo dispara RentalService cuando la operación ya está guardada.
class RentalRequested
{
    use Dispatchable, SerializesModels;

    public function __construct(public Rental $rental) {}
}
