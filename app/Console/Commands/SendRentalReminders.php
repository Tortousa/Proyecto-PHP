<?php

namespace App\Console\Commands;

use App\Mail\RentalReminderMail;
use App\Models\Rental;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

// Recuerda a cada cliente que al día siguiente recoge el coche (reservas confirmadas).
// Los emails se encolan (Mail::queue) para no bloquear el comando con el servidor de correo.
class SendRentalReminders extends Command
{
    protected $signature = 'app:send-rental-reminders {--date= : Día de recogida (Y-m-d); por defecto, mañana}';
    protected $description = 'Envía un recordatorio por email a los clientes que recogen el coche al día siguiente';

    public function handle(): int
    {
        $day = $this->option('date') ? Carbon::parse($this->option('date')) : now()->addDay();

        $rentals = Rental::with(['customer', 'car.maker', 'car.model', 'pickupBranch'])
            ->where('status', 'confirmed')
            ->whereDate('start_date', $day->toDateString())
            ->get();

        foreach ($rentals as $rental) {
            Mail::to($rental->customer)->queue(new RentalReminderMail($rental));
        }

        $this->info("Recordatorios encolados para el {$day->format('d/m/Y')}: {$rentals->count()}.");

        return self::SUCCESS;
    }
}
