<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrder extends Model
{
    use HasFactory;

    public const TYPES = [
        'breakdown' => 'Avería',
        'maintenance' => 'Revisión',
        'inspection' => 'Inspección',
    ];

    public const STATUSES = [
        'open' => 'Abierta',
        'in_progress' => 'En curso',
        'completed' => 'Completada',
    ];

    protected $fillable = [
        'car_id', 'reported_by_id', 'type', 'description', 'status',
        'odometer', 'findings', 'due_date', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }
}