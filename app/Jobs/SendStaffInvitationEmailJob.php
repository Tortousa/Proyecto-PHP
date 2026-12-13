<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsFailure;
use App\Mail\StaffInvitationMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

// Envía al nuevo empleado el enlace para elegir su contraseña.
// El token se crea aquí (al enviar) y no al dar el alta, para que su caducidad empiece a contar
// cuando el correo sale; usa el mismo sistema que "¿Olvidaste tu contraseña?".
class SendStaffInvitationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, ReportsFailure, SerializesModels;

    public function __construct(public User $user) {}

    public function handle(): void
    {
        $url = route('password.reset', [
            'token' => Password::broker()->createToken($this->user),
            'email' => $this->user->email,
        ]);

        Mail::to($this->user)->send(new StaffInvitationMail($this->user, $url));
    }

    protected function failureContext(): string
    {
        return __('Staff invitation to :email', ['email' => $this->user->email]);
    }
}
