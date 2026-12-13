<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// El admin ha dado de alta una cuenta de personal desde el panel (AdminUsers).
// Lo escucha SendStaffInvitation, que envía en cola el correo para elegir contraseña.
class StaffAccountCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user) {}
}
