<?php

namespace App\Listeners;

use App\Events\RentalRequested;
use App\Jobs\SendRentalRequestedEmailJob;

// Listener del evento RentalRequested.
// Delega el aviso al personal de la sucursal en un job en cola para no retrasar la respuesta al cliente.
class NotifyBranchOfRentalRequest
{
    public function handle(RentalRequested $event): void
    {
        SendRentalRequestedEmailJob::dispatch($event->rental);
    }
}
