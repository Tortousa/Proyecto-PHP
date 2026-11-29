<?php

namespace App\Console\Commands;

use App\Models\Rental;
use Illuminate\Console\Command;

// Alquileres en curso cuya fecha de devolución ya ha pasado y el coche no se ha devuelto.
class OverdueReturns extends Command
{
    protected $signature = 'app:overdue-returns {--branch= : Código de sucursal (p. ej. VLC01)}';
    protected $description = 'Lista los alquileres en curso con la devolución vencida';

    public function handle(): int
    {
        $rentals = Rental::with(['customer', 'car.maker', 'car.model', 'returnBranch'])
            ->where('status', 'active')
            ->whereDate('end_date', '<', now()->toDateString())
            ->when($this->option('branch'), fn ($q, $code) => $q->whereHas('returnBranch', fn ($b) => $b->where('code', $code)))
            ->orderBy('end_date')
            ->get();

        if ($rentals->isEmpty()) {
            $this->info('No hay devoluciones vencidas.');

            return self::SUCCESS;
        }

        $this->table(['Reserva', 'Cliente', 'Teléfono', 'Vehículo', 'Debía volver', 'Días de retraso', 'Sucursal'], $rentals->map(fn (Rental $r) => [
            $r->id,
            $r->customer->name,
            $r->customer->phone ?? '—',
            $r->car->maker->name . ' ' . $r->car->model->name . ' · ' . $r->car->plate,
            $r->end_date->format('d/m/Y'),
            (int) $r->end_date->diffInDays(now()->startOfDay()),
            $r->returnBranch?->code,
        ]));
        $this->warn("{$rentals->count()} devoluciones vencidas.");

        return self::SUCCESS;
    }
}
