<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

// Vehículo de la flota de Segunda Marcha. Pertenece a una sucursal (no a un usuario).
// published_at indica que el vehículo está visible en el catálogo público (null = fuera de catálogo).
class Car extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'maker_id',
        'model_id',
        'car_type_id',
        'fuel_type_id',
        'year',
        'plate',
        'vin',
        'mileage',
        'daily_rate',
        'deposit',
        'description',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate'   => 'decimal:2',
            'deposit'      => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    // =====================
    // Relaciones
    // =====================

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    // Ciudad de la sucursal (cars.branch_id → branches.city_id → cities.id).
    // Mantiene $car->city y with('city') funcionando en vistas, PDFs y API.
    public function city(): HasOneThrough
    {
        return $this->hasOneThrough(City::class, Branch::class, 'id', 'id', 'branch_id', 'city_id');
    }

    public function maker(): BelongsTo
    {
        return $this->belongsTo(Maker::class);
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(CarModel::class);
    }

    public function carType(): BelongsTo
    {
        return $this->belongsTo(CarType::class);
    }

    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(FuelType::class);
    }

    // Equipamiento de serie (n:n con features)
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class);
    }

    // chaperone: la imagen ya sabe cuál es su coche, sin otra consulta (lo necesita CarImages::url)
    public function primaryImage(): HasOne
    {
        return $this->hasOne(CarImages::class)->oldestOfMany('position')->chaperone('car');
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImages::class)->chaperone('car');
    }

    // Clientes que han guardado el vehículo en su lista (pivote con notes y added_at)
    public function favouredUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favourite_cars', 'car_id', 'user_id');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    // =====================
    // Scopes
    // =====================

    // Visibles en el catálogo público: publicados y de una sucursal activa.
    // Al desactivar una sucursal sus coches salen del catálogo y no se pueden reservar
    // (el personal los sigue gestionando y las reservas ya hechas se mantienen).
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('cars.published_at')
            ->whereHas('branch', fn (Builder $q) => $q->active());
    }

    // ¿Se puede reservar ahora? Mismas reglas que el scope published()
    public function isBookable(): bool
    {
        return $this->published_at !== null && (bool) $this->branch?->is_active;
    }

    // ¿Puede ver este usuario el detalle (ficha web, API y PDF)?
    // Cualquiera, si el coche está en el catálogo; si no (sin publicar o de una sucursal inactiva),
    // solo quien lo gestiona según CarPolicy::view (admin y personal de su sucursal).
    // Para el resto se responde 404: no se revela que el coche existe.
    public function isVisibleTo(?User $user): bool
    {
        return $this->isBookable() || ($user?->can('view', $this) ?? false);
    }

    public function scopeAtBranch(Builder $query, Branch|int $branch): Builder
    {
        return $query->where('branch_id', $branch instanceof Branch ? $branch->id : $branch);
    }

    public function scopeOfFuelType(Builder $query, $fuelTypeId): Builder
    {
        return $query->where('fuel_type_id', $fuelTypeId);
    }

    // Filtra por nombre de marca (relación 1:N)
    public function scopeByMaker(Builder $query, string $makerName): Builder
    {
        return $query->whereHas('maker', fn ($q) => $q->where('name', 'like', '%' . $makerName . '%'));
    }

    // Vehículos de sucursales situadas en una provincia/estado
    public function scopeInState(Builder $query, $stateId): Builder
    {
        return $query->whereHas('branch.city', fn ($q) => $q->where('state_id', $stateId));
    }

    // Rango de tarifa diaria. Cada límite es opcional: null = sin límite por ese lado
    public function scopePriceBetween(Builder $query, $minPrice, $maxPrice): Builder
    {
        return $query
            ->when($minPrice !== null, fn (Builder $q) => $q->where('daily_rate', '>=', $minPrice))
            ->when($maxPrice !== null, fn (Builder $q) => $q->where('daily_rate', '<=', $maxPrice));
    }

    // Coches que tienen TODO el equipamiento indicado (relación n:m con features)
    public function scopeWithFeatures(Builder $query, array $featureIds): Builder
    {
        return $query->when($featureIds, fn (Builder $q) => $q
            ->whereHas('features', fn (Builder $f) => $f->whereIn('features.id', $featureIds), '=', count($featureIds)));
    }

    // Libres en todo el intervalo [start, end]: sin reservas que bloqueen esas fechas
    // y sin órdenes de taller abiertas que retengan el coche (relaciones 1:N con subconsultas).
    public function scopeAvailableBetween(Builder $query, $start, $end): Builder
    {
        return $query
            ->whereDoesntHave('rentals', fn (Builder $q) => $q->overlapping($start, $end))
            ->whereDoesntHave('workOrders', fn (Builder $q) => $q->blockingBetween($start, $end));
    }
}
