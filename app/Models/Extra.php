<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Servicio adicional que el cliente contrata con la reserva (GPS, silla infantil, conductor adicional...).
// El precio de aquí es el de catálogo; el acordado se congela en la tabla pivote rental_extra.
class Extra extends Model
{
    use HasFactory;

    public const PRICING_TYPES = [
        'per_day'    => 'Por día',
        'per_rental' => 'Por alquiler',
    ];

    protected $fillable = [
        'code', 'name', 'description', 'pricing_type', 'price', 'max_quantity', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price'        => 'decimal:2',
            'max_quantity' => 'integer',
            'is_active'    => 'boolean',
        ];
    }

    public function rentals(): BelongsToMany
    {
        return $this->belongsToMany(Rental::class, 'rental_extra')
            ->using(RentalExtra::class)
            ->withPivot(RentalExtra::COLUMNS)
            ->withTimestamps();
    }

    // Importe de catálogo para una cantidad y duración dadas
    public function priceFor(int $quantity, int $days): float
    {
        $units = $this->pricing_type === 'per_day' ? $days : 1;

        return round((float) $this->price * $quantity * $units, 2);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
