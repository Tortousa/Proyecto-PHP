<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Cobertura de seguro que el cliente elige al reservar.
// La reserva copia daily_price y deductible para que un cambio de tarifa no altere reservas hechas.
class Insurance extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'description', 'daily_price', 'deductible', 'is_active'];

    protected function casts(): array
    {
        return [
            'daily_price' => 'decimal:2',
            'deductible'  => 'decimal:2',
            'is_active'   => 'boolean',
        ];
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
