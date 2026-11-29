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
    protected $signature = 'app:fleet-availability {start : Fecha de inicio (Y-m-d)} {end : Fecha de fin (Y-m-d)}';
    protected $description = 'Muestra cuántos vehículos del catálogo están libres en cada sucursal entre dos fechas';

    public function handle(): int
    {
        try {
            $start = Carbon::parse($this->argument('start'))->toDateString();
            $end   = Carbon::parse($this->argument('end'))->toDateString();
        } catch (\Throwable) {
            $this->error('Las fechas deben tener el formato Y-m-d.');

            return self::INVALID;
        }

        if ($end < $start) {
            $this->error('La fecha de fin no puede ser anterior a la de inicio.');

            return self::INVALID;
        }

        $rows = Branch::active()->orderBy('code')->get()->map(function (Branch $branch) use ($start, $end) {
            $total = Car::published()->atBranch($branch)->count();
            $free  = Car::published()->atBranch($branch)->availableBetween($start, $end)->count();

            return [$branch->code, $branch->name, $total, $free, $total - $free];
        });

        $this->table(['Código', 'Sucursal', 'En catálogo', 'Libres', 'Ocupados'], $rows);
        $this->info("Libres del {$start} al {$end}: {$rows->sum(3)} de {$rows->sum(2)}.");

        return self::SUCCESS;
    }
}
