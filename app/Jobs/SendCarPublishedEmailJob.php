<?php

namespace App\Jobs;

use App\Jobs\Concerns\ReportsFailure;
use App\Mail\CarPublishedMail;
use App\Models\Car;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

// Job que avisa a los gerentes de la sucursal cuando un vehículo entra en el catálogo.
// También usa ShouldQueue para ejecutarse en cola y no bloquear la petición HTTP.
class SendCarPublishedEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, ReportsFailure, SerializesModels;

    public function __construct(public Car $car) {}

    public function handle(): void
    {
        $managers = User::ofBranch($this->car->branch_id)->where('rol', User::MANAGER)->get();

        if ($managers->isNotEmpty()) {
            Mail::to($managers)->send(new CarPublishedMail($this->car));
        }
    }

    protected function failureContext(): string
    {
        return __('Published vehicle notice (vehicle #:id) to its branch managers', ['id' => $this->car->id]);
    }
}
