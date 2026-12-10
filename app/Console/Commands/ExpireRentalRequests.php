<?php

namespace App\Console\Commands;

use App\Models\Rental;
use Illuminate\Console\Command;

// Cancela las solicitudes que nadie confirmó a tiempo: si ya ha llegado el día de recogida
// y siguen "solicitadas", el coche deja de estar bloqueado para esas fechas.
// Se ejecuta cada noche (routes/console.php) y también desde el panel de administración.
class ExpireRentalRequests extends Command
{
    protected $signature = 'app:expire-rental-requests {--dry-run : Show which ones would expire without changing them}';
    protected $description = 'Cancels unconfirmed rental requests whose pickup date has already arrived';

    public function handle(): int
    {
        $expired = Rental::with(['car.maker', 'car.model', 'customer'])
            ->where('status', 'requested')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->orderBy('start_date')
            ->get();

        if ($expired->isEmpty()) {
            $this->info(__('There are no expired requests.'));

            return self::SUCCESS;
        }

        $this->table([__('Rental'), __('Customer'), __('Vehicle'), __('Pickup')], $expired->map(fn (Rental $r) => [
            $r->id, $r->customer->name, $r->car->maker->name . ' ' . $r->car->model->name, $r->start_date->format('d/m/Y'),
        ]));

        if ($this->option('dry-run')) {
            $this->warn(__(':count requests would expire (nothing has been changed).', ['count' => $expired->count()]));

            return self::SUCCESS;
        }

        Rental::whereKey($expired->modelKeys())->update(['status' => 'cancelled']);
        $this->info(__(':count requests cancelled.', ['count' => $expired->count()]));

        return self::SUCCESS;
    }
}
