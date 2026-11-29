<?php

namespace App\Listeners;

use App\Events\UserRegistered;
use Illuminate\Contracts\Auth\MustVerifyEmail;

// Listener del evento UserRegistered (registro web y API).
// Envía el email con el enlace firmado para confirmar la dirección de correo.
// Hasta que lo confirme, el middleware `verified` no le deja entrar en la zona privada.
class SendEmailVerification
{
    public function handle(UserRegistered $event): void
    {
        $user = $event->user;

        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }
    }
}
