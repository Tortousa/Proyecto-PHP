<?php

namespace App\Models;

use App\Models\CarModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_rentable' => 'boolean',
            'daily_rental_price' => 'decimal:2',
        ];
    }

    protected $fillable = [
        'maker_id',
        'model_id',
        'year',
        'price',
        'is_rentable',
        'daily_rental_price',
        'vin',
        'mileage',
        'car_type_id',
        'fuel_type_id',
        'user_id',
        'city_id',
        'address',
        'phone',
        'description',
        'published_at',
    ];

    public function primaryImage(): HasOne
    {
        return $this->hasOne(CarImages::class)
            ->oldestOfMany('position');
    }
    
    public function images(): HasMany
    {
        return $this->hasMany(CarImages::class);
    }

    public function carType(): BelongsTo
    {
        return $this->belongsTo(CarType::class);
    }

    public function favouredUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favourite_cars', 'car_id', 'user_id');
    }

    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(FuelType::class);
    }

    public function maker(): BelongsTo
    {
        return $this->belongsTo(Maker::class);
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(CarModel::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');;
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    // 1. Scope para filtrar por tipo de combustible
    public function scopeOfFuelType($query, $fuelTypeId)
    {
        return $query->where('fuel_type_id', $fuelTypeId);
    }

    // 2. Scope filtrar por Marca (Relación 1:N)
    public function scopeByMaker($query, $makerName)
    {
        return $query->whereHas('maker', function ($q) use ($makerName) {
            $q->where('name', 'like', '%' . $makerName . '%');
        });
    }

    // 3. Scope de búsqueda por ubicación
    public function scopeInState($query, $stateId)
    {
        return $query->whereHas('city', function ($q) use ($stateId) {
            $q->where('state_id', $stateId);
        });
    }

    // Scope para filtrar por rango de precio
    public function scopePriceBetween($query, $minPrice, $maxPrice)
    {
        return $query->whereBetween('price', [$minPrice, $maxPrice]);
    }
}
