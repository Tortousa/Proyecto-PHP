<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsFailure;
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
    use Dispatchable, InteractsWithQueue, Queueable, ReportsFailure, SerializesModels;

    public function __construct(public Rental $rental) {}

    public function handle(): void
    {
        Mail::to($this->rental->customer)->send(new RentalDecisionMail($this->rental));
    }

    protected function failureContext(): string
    {
        return __('Answer to the request (rental #:id) for :email', ['id' => $this->rental->id, 'email' => $this->rental->customer?->email]);
    }
}
