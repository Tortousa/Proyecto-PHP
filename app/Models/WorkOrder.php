<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Orden de trabajo de taller. Mientras está abierta o en curso, el intervalo
// [start_date, end_date] bloquea las reservas del vehículo.
class WorkOrder extends Model
{
    use HasFactory;

    public const TYPES = [
        'breakdown'   => 'Breakdown',
        'maintenance' => 'Service',
        'inspection'  => 'Inspection',
    ];

    public const STATUSES = [
        'open'        => 'Open',
        'in_progress' => 'In progress',
        'completed'   => 'Completed',
    ];

    public const BLOCKING_STATUSES = ['open', 'in_progress'];

    protected $fillable = [
        'car_id', 'reported_by_id', 'assigned_to_id', 'type', 'description', 'status',
        'odometer', 'start_date', 'end_date', 'findings', 'cost', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date'   => 'date',
            'end_date'     => 'date',
            'cost'         => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    // withTrashed: el historial de taller conserva el vehículo aunque se haya dado de baja
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    // =====================
    // Scopes
    // =====================

    // Órdenes abiertas o en curso: el coche está (o estará) en el taller
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', self::BLOCKING_STATUSES);
    }

    // Órdenes que retienen el coche en algún día del intervalo [start, end].
    // Sin fecha de inicio cuenta desde siempre y sin fecha de fin, hasta que se cierre la orden.
    public function scopeBlockingBetween(Builder $query, $start, $end): Builder
    {
        return $query->blocking()
            ->where(fn (Builder $q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $end))
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $start));
    }

    // Órdenes que puede ver cada usuario: el admin todas; el personal, las de los coches de su sucursal
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('car', fn (Builder $cars) => $cars->atBranch($user->branch_id ?? 0));
    }
}
