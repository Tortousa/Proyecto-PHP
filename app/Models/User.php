<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    public const ROLES = [
        'user' => 'Usuario',
        'admin' => 'Administrador',
        'gerente_sucursal' => 'Gerente de Sucursal',
        'agente_entrega' => 'Agente de Entrega',
        'mecanico_taller' => 'Mecánico / Taller',
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'rol',
        'branch_city_id',
        'google_id',
        'facebook_id',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'rol',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // =====================
    // Roles
    // =====================
    public function hasRole(string $rol): bool
    {
        return $this->rol === $rol;
    }

    public function hasAnyRole(string ...$roles): bool
    {
        return in_array($this->rol, $roles, true);
    }


    // =====================
    // Relaciones
    // =====================

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }

    public function favouriteCars(): BelongsToMany
    {
        // withPivot() le dice a Laravel que exponga las columnas especiales de la tabla pivote.
        // Sin esto, solo tendríamos car_id y user_id — no podríamos leer notes ni added_at.
        return $this->belongsToMany(Car::class, 'favourite_cars')
            ->withPivot('notes', 'added_at')
            ->orderByPivot('added_at', 'desc');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class, 'customer_id');
    }

    public function branchCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'branch_city_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'reported_by_id');
    }
}
