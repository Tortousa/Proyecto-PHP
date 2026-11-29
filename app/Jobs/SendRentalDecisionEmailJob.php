<?php

namespace App\Jobs;

use App\Mail\RentalDecisionMail;
use App\Models\Rental;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

// Job en cola: comunica al cliente si su reserva se ha confirmado o rechazado.
class SendRentalDecisionEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public Rental $rental) {}

    public function handle(): void
    {
        Mail::to($this->rental->customer)->send(new RentalDecisionMail($this->rental));
    }
}
