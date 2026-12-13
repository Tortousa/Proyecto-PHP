<?php

namespace App\Listeners;

use App\Events\StaffAccountCreated;
use App\Jobs\SendStaffInvitationEmailJob;

// Delega el correo de invitación a un job en cola: si el servidor de correo falla,
// el alta ya está hecha y el envío se reintenta (y el admin lo ve en "Failed deliveries").
class SendStaffInvitation
{
    public function handle(StaffAccountCreated $event): void
    {
        SendStaffInvitationEmailJob::dispatch($event->user);
    }
}
