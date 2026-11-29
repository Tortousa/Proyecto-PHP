<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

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

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    // =====================
    // Scopes
    // =====================

    // Reservas que ocupan el vehículo en algún día del intervalo [start, end] (ambos incluidos).
    // Solo cuentan los estados que bloquean el coche (solicitada, confirmada, en curso).
    public function scopeOverlapping(Builder $query, $start, $end): Builder
    {
        return $query->whereIn('status', self::BLOCKING_STATUSES)
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start);
    }

    // Reservas que puede ver cada usuario:
    // - admin: todas.
    // - gerente y agente: las que se recogen o se devuelven en su sucursal.
    // - cliente (y cualquier otro rol): solo las suyas.
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->hasAnyRole(User::MANAGER, User::AGENT)) {
            return $query->where(fn (Builder $q) => $q
                ->where('pickup_branch_id', $user->branch_id)
                ->orWhere('return_branch_id', $user->branch_id));
        }

        return $query->where('customer_id', $user->id);
    }

    // ¿Se recoge o se devuelve en esa sucursal? (lo usa RentalPolicy)
    public function involvesBranch(?int $branchId): bool
    {
        return $branchId !== null
            && ($this->pickup_branch_id === $branchId || $this->return_branch_id === $branchId);
    }

    // =====================
    // Importes congelados
    // =====================

    // Contrata un extra (o cambia su cantidad) guardando en el pivote la cantidad,
    // el tipo de tarifa, el precio unitario acordado y el subtotal.
    // Si el extra ya estaba contratado se respeta el precio acordado entonces,
    // aunque el precio de catálogo haya cambiado después.
    public function addExtra(Extra $extra, int $quantity = 1): void
    {
        if (!$extra->is_active) {
            throw new InvalidArgumentException("El extra {$extra->code} no está disponible.");
        }
        if ($quantity < 1 || $quantity > $extra->max_quantity) {
            throw new InvalidArgumentException("Cantidad no válida para {$extra->code}: máximo {$extra->max_quantity}.");
        }

        $agreed      = $this->extras()->whereKey($extra->id)->first()?->pivot;
        $unitPrice   = $agreed ? (float) $agreed->unit_price : (float) $extra->price;
        $pricingType = $agreed->pricing_type ?? $extra->pricing_type;
        $units       = $pricingType === 'per_day' ? $this->days : 1;

        $this->extras()->syncWithoutDetaching([
            $extra->id => [
                'quantity'     => $quantity,
                'pricing_type' => $pricingType,
                'unit_price'   => $unitPrice,
                'subtotal'     => round($unitPrice * $quantity * $units, 2),
            ],
        ]);

        $this->recalculateTotals();
    }

    public function removeExtra(Extra $extra): void
    {
        $this->extras()->detach($extra->id);
        $this->recalculateTotals();
    }

    // Copia en la reserva el precio diario y la franquicia del seguro elegido (null = sin seguro)
    public function applyInsurance(?Insurance $insurance): void
    {
        $this->insurance_id         = $insurance?->id;
        $this->insurance_daily_rate = $insurance?->daily_price ?? 0;
        $this->insurance_deductible = $insurance?->deductible ?? 0;

        $this->recalculateTotals();
    }

    // total_price = base (días × tarifa) + seguro (días × precio diario) + extras (suma del pivote).
    // La fianza no entra en el total: se guarda aparte en deposit_amount.
    public function recalculateTotals(): void
    {
        $this->base_amount      = round((float) $this->daily_rate * $this->days, 2);
        $this->insurance_amount = round((float) $this->insurance_daily_rate * $this->days, 2);
        $this->extras_amount    = round((float) $this->extras()->sum('rental_extra.subtotal'), 2);
        $this->total_price      = round((float) $this->base_amount + (float) $this->insurance_amount + (float) $this->extras_amount, 2);

        $this->save();
    }
}
