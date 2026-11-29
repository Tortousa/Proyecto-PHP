<?php

namespace App\Listeners;

use App\Events\RentalDecided;
use App\Jobs\SendRentalDecisionEmailJob;

// Listener del evento RentalDecided: avisa al cliente de si su solicitud se ha confirmado o rechazado.
class NotifyCustomerOfRentalDecision
{
    public function handle(RentalDecided $event): void
    {
        SendRentalDecisionEmailJob::dispatch($event->rental);
    }
}
