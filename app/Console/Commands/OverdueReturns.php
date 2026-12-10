<?php

namespace App\Console\Commands;

use App\Models\Rental;
use Illuminate\Console\Command;

// Alquileres en curso cuya fecha de devolución ya ha pasado y el coche no se ha devuelto.
class OverdueReturns extends Command
{
    protected $signature = 'app:overdue-returns {--branch= : Branch code (e.g. VLC01)}';
    protected $description = 'Lists active rentals whose return date has passed';

    public function handle(): int
    {
        $rentals = Rental::with(['customer', 'car.maker', 'car.model', 'returnBranch'])
            ->where('status', 'active')
            ->whereDate('end_date', '<', now()->toDateString())
            ->when($this->option('branch'), fn ($q, $code) => $q->whereHas('returnBranch', fn ($b) => $b->where('code', $code)))
            ->orderBy('end_date')
            ->get();

        if ($rentals->isEmpty()) {
            $this->info(__('There are no overdue returns.'));

            return self::SUCCESS;
        }

        $this->table([__('Rental'), __('Customer'), __('Phone'), __('Vehicle'), __('Due back'), __('Days late'), __('Branch')], $rentals->map(fn (Rental $r) => [
            $r->id,
            $r->customer->name,
            $r->customer->phone ?? '—',
            $r->car->maker->name . ' ' . $r->car->model->name . ' · ' . $r->car->plate,
            $r->end_date->format('d/m/Y'),
            (int) $r->end_date->diffInDays(now()->startOfDay()),
            $r->returnBranch?->code,
        ]));
        $this->warn(__(':count overdue returns.', ['count' => $rentals->count()]));

        return self::SUCCESS;
    }
}
