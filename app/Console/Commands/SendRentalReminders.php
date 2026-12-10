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
    protected $signature = 'app:send-rental-reminders {--date= : Pickup day (Y-m-d); tomorrow by default}';
    protected $description = 'Emails a reminder to customers who pick up their vehicle the next day';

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

        $this->info(__('Reminders queued for :date: :count.', ['date' => $day->format('d/m/Y'), 'count' => $rentals->count()]));

        return self::SUCCESS;
    }
}
