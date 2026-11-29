<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Reserva/alquiler de un vehículo. Todos los importes se congelan al reservar:
// tarifa diaria, seguro (precio y franquicia) y extras (en el pivote rental_extra).
// total_price = base_amount + insurance_amount + extras_amount (ingreso).
// La fianza (deposit_amount) es independiente: se retiene y se devuelve, no es ingreso.
class Rental extends Model
{
    use HasFactory;

    public const STATUSES = [
        'requested' => 'Solicitado',
        'confirmed' => 'Confirmado',
        'rejected'  => 'Rechazado',
        'active'    => 'En curso',
        'completed' => 'Completado',
        'cancelled' => 'Cancelado',
    ];

    // Estados que ocupan el vehículo en su intervalo de fechas
    public const BLOCKING_STATUSES = ['requested', 'confirmed', 'active'];

    public const PAYMENT_STATUSES = [
        'unpaid'   => 'Pendiente de pago',
        'paid'     => 'Pagado',
        'refunded' => 'Reembolsado',
    ];

    public const DEPOSIT_STATUSES = [
        'pending'  => 'Pendiente',
        'held'     => 'Retenida',
        'returned' => 'Devuelta',
        'retained' => 'Ejecutada',
    ];

    protected $fillable = [
        'car_id', 'customer_id', 'managed_by_id',
        'pickup_branch_id', 'return_branch_id', 'insurance_id',
        'start_date', 'end_date', 'days', 'mileage_limit',
        'daily_rate', 'insurance_daily_rate', 'insurance_deductible',
        'base_amount', 'insurance_amount', 'extras_amount', 'total_price',
        'deposit_amount', 'deposit_status',
        'status', 'payment_status', 'paid_at', 'contract_number',
        'customer_signature', 'staff_signature', 'return_customer_signature',
        'return_staff_signature', 'start_mileage', 'end_mileage',
        'handed_over_at', 'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date'           => 'date',
            'end_date'             => 'date',
            'days'                 => 'integer',
            'mileage_limit'        => 'integer',
            'daily_rate'           => 'decimal:2',
            'insurance_daily_rate' => 'decimal:2',
            'insurance_deductible' => 'decimal:2',
            'base_amount'          => 'decimal:2',
            'insurance_amount'     => 'decimal:2',
            'extras_amount'        => 'decimal:2',
            'total_price'          => 'decimal:2',
            'deposit_amount'       => 'decimal:2',
            'paid_at'              => 'datetime',
            'handed_over_at'       => 'datetime',
            'returned_at'          => 'datetime',
        ];
    }

    // withTrashed: una reserva histórica conserva su vehículo aunque se haya dado de baja de la flota
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // Empleado que gestionó la última acción (confirmación, entrega o devolución)
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by_id');
    }

    public function pickupBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'pickup_branch_id');
    }

    public function returnBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'return_branch_id');
    }

    public function insurance(): BelongsTo
    {
        return $this->belongsTo(Insurance::class);
    }

    // Extras contratados con cantidad y precio acordado (pivote rental_extra)
    public function extras(): BelongsToMany
    {
        return $this->belongsToMany(Extra::class, 'rental_extra')
            ->using(RentalExtra::class)
            ->withPivot(RentalExtra::COLUMNS)
            ->withTimestamps();
    }
}
