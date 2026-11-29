<?php

namespace App\Console\Commands;

use App\Models\Rental;
use Illuminate\Console\Command;

// Cancela las solicitudes que nadie confirmó a tiempo: si ya ha llegado el día de recogida
// y siguen "solicitadas", el coche deja de estar bloqueado para esas fechas.
// Se ejecuta cada noche (routes/console.php) y también desde el panel de administración.
class ExpireRentalRequests extends Command
{
    protected $signature = 'app:expire-rental-requests {--dry-run : Muestra cuáles caducarían sin cambiarlas}';
    protected $description = 'Cancela las solicitudes de reserva sin confirmar cuya fecha de recogida ya ha llegado';

    public function handle(): int
    {
        $expired = Rental::with(['car.maker', 'car.model', 'customer'])
            ->where('status', 'requested')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->orderBy('start_date')
            ->get();

        if ($expired->isEmpty()) {
            $this->info('No hay solicitudes caducadas.');

            return self::SUCCESS;
        }

        $this->table(['Reserva', 'Cliente', 'Vehículo', 'Recogida'], $expired->map(fn (Rental $r) => [
            $r->id, $r->customer->name, $r->car->maker->name . ' ' . $r->car->model->name, $r->start_date->format('d/m/Y'),
        ]));

        if ($this->option('dry-run')) {
            $this->warn("{$expired->count()} solicitudes caducarían (no se ha cambiado nada).");

            return self::SUCCESS;
        }

        Rental::whereKey($expired->modelKeys())->update(['status' => 'cancelled']);
        $this->info("{$expired->count()} solicitudes canceladas.");

        return self::SUCCESS;
    }
}
