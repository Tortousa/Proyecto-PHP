<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Sucursal de Segunda Marcha: tiene ciudad, horario, flota propia y personal asignado
// (gerente, agentes de entrega y mecánicos).
class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'city_id', 'address', 'phone', 'email',
        'opens_at', 'closes_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }

    // Personal que trabaja en la sucursal (los clientes no tienen sucursal)
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function pickups(): HasMany
    {
        return $this->hasMany(Rental::class, 'pickup_branch_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(Rental::class, 'return_branch_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
