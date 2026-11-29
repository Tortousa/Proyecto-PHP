<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Orden de trabajo de taller. Mientras está abierta o en curso, el intervalo
// [start_date, end_date] bloquea las reservas del vehículo.
class WorkOrder extends Model
{
    use HasFactory;

    public const TYPES = [
        'breakdown'   => 'Avería',
        'maintenance' => 'Revisión',
        'inspection'  => 'Inspección',
    ];

    public const STATUSES = [
        'open'        => 'Abierta',
        'in_progress' => 'En curso',
        'completed'   => 'Completada',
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
}
