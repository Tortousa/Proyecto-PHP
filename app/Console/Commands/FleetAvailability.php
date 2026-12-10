<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Car;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

// Disponibilidad de la flota por sucursal en un intervalo de fechas
// (usa el scope Car::availableBetween: sin reservas ni taller en esas fechas).
class FleetAvailability extends Command
{
    protected $signature = 'app:fleet-availability {start : Start date (Y-m-d)} {end : End date (Y-m-d)}';
    protected $description = 'Shows how many catalogue vehicles are free at each branch between two dates';

    public function handle(): int
    {
        try {
            $start = Carbon::parse($this->argument('start'))->toDateString();
            $end   = Carbon::parse($this->argument('end'))->toDateString();
        } catch (\Throwable) {
            $this->error(__('Dates must use the Y-m-d format.'));

            return self::INVALID;
        }

        if ($end < $start) {
            $this->error(__('The end date cannot be earlier than the start date.'));

            return self::INVALID;
        }

        $rows = Branch::active()->orderBy('code')->get()->map(function (Branch $branch) use ($start, $end) {
            $total = Car::published()->atBranch($branch)->count();
            $free  = Car::published()->atBranch($branch)->availableBetween($start, $end)->count();

            return [$branch->code, $branch->name, $total, $free, $total - $free];
        });

        $this->table([__('Code'), __('Branch'), __('In catalogue'), __('Free'), __('Booked')], $rows);
        $this->info(__('Free from :start to :end: :free of :total.', ['start' => $start, 'end' => $end, 'free' => $rows->sum(3), 'total' => $rows->sum(2)]));

        return self::SUCCESS;
    }
}
