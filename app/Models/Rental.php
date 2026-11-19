<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rental extends Model
{
    use HasFactory;

    public const STATUSES = [
        'requested' => 'Solicitado',
        'confirmed' => 'Confirmado',
        'rejected' => 'Rechazado',
        'active' => 'En curso',
        'completed' => 'Completado',
        'cancelled' => 'Cancelado',
    ];

    protected $fillable = [
        'car_id', 'customer_id', 'managed_by_id', 'start_date', 'end_date',
        'daily_rate', 'total_price', 'status', 'contract_number',
        'customer_signature', 'staff_signature', 'return_customer_signature',
        'return_staff_signature', 'start_mileage', 'end_mileage',
        'handed_over_at', 'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'daily_rate' => 'decimal:2',
            'total_price' => 'decimal:2',
            'handed_over_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by_id');
    }
}