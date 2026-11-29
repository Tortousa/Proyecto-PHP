<?php

namespace App\Jobs;

use App\Mail\RentalRequestedMail;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

// Job en cola: avisa al gerente y a los agentes de la sucursal de recogida de una nueva solicitud.
class SendRentalRequestedEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60; // segundos entre reintentos si el servidor de correo falla

    public function __construct(public Rental $rental) {}

    public function handle(): void
    {
        $staff = User::ofBranch($this->rental->pickup_branch_id)
            ->whereIn('rol', [User::MANAGER, User::AGENT])
            ->get();

        if ($staff->isNotEmpty()) {
            Mail::to($staff)->send(new RentalRequestedMail($this->rental));
        }
    }
}
