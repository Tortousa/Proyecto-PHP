<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// MustVerifyEmail: el middleware `verified` exige email confirmado para entrar en la zona privada.
// El email de verificación se envía al registrarse (listener SendEmailVerification).
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasApiTokens;

    // Claves de rol guardadas en users.rol
    public const CUSTOMER = 'user';
    public const ADMIN    = 'admin';
    public const MANAGER  = 'gerente_sucursal';
    public const AGENT    = 'agente_entrega';
    public const MECHANIC = 'mecanico_taller';

    public const ROLES = [
        self::CUSTOMER => 'Customer',
        self::ADMIN    => 'Administrator',
        self::MANAGER  => 'Branch manager',
        self::AGENT    => 'Delivery agent',
        self::MECHANIC => 'Mechanic / Workshop',
    ];

    // Roles que trabajan en una sucursal concreta (branch_id obligatorio)
    public const BRANCH_ROLES = [self::MANAGER, self::AGENT, self::MECHANIC];

    // Roles que el admin puede dar de alta desde el panel (los clientes se registran solos)
    public const STAFF_ROLES = [self::ADMIN, self::MANAGER, self::AGENT, self::MECHANIC];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'rol',
        'branch_id',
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
            'anonymized_at'     => 'datetime',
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

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ADMIN);
    }

    // Empleado de una sucursal (gerente, agente o mecánico)
    public function isStaff(): bool
    {
        return $this->hasAnyRole(...self::BRANCH_ROLES);
    }

    // ¿Trabaja en la sucursal indicada? (acepta modelo o id; null = sin sucursal)
    public function worksAt(Branch|int|null $branch): bool
    {
        $branchId = $branch instanceof Branch ? $branch->id : $branch;

        return $this->branch_id !== null && $branchId !== null && $this->branch_id === $branchId;
    }

    // Cuenta cerrada con historial (ver AccountService)
    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }

    public function roleLabel(): string
    {
        return __(self::ROLES[$this->rol] ?? $this->rol);
    }

    // =====================
    // Scopes
    // =====================

    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereIn('rol', self::BRANCH_ROLES);
    }

    public function scopeCustomers(Builder $query): Builder
    {
        return $query->where('rol', self::CUSTOMER);
    }

    public function scopeOfBranch(Builder $query, Branch|int $branch): Builder
    {
        return $query->where('branch_id', $branch instanceof Branch ? $branch->id : $branch);
    }

    // =====================
    // Relaciones
    // =====================

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    // Vehículos guardados por el cliente (pivote favourite_cars con notes y added_at)
    public function favouriteCars(): BelongsToMany
    {
        return $this->belongsToMany(Car::class, 'favourite_cars')
            ->withPivot('notes', 'added_at')
            ->orderByPivot('added_at', 'desc');
    }

    // Añade o quita un coche de favoritos y devuelve el estado final (true = es favorito).
    // El estado se consulta en la base de datos, nunca se confía en el que envía el navegador
    // (un componente Livewire puede recibir datos manipulados). Solo se puede añadir un coche
    // que el usuario puede ver (CarPolicy / catálogo); quitarlo siempre se permite.
    // Devuelve null si el coche no existe o no se puede añadir.
    public function toggleFavourite(int $carId): ?bool
    {
        if ($this->favouriteCars()->whereKey($carId)->exists()) {
            $this->favouriteCars()->detach($carId);

            return false;
        }

        $car = Car::find($carId);
        if (!$car || !$car->isVisibleTo($this)) {
            return null;
        }

        $this->favouriteCars()->attach($carId, ['notes' => null, 'added_at' => now()]);

        return true;
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class, 'customer_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'reported_by_id');
    }

    public function assignedWorkOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'assigned_to_id');
    }
}
