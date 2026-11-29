<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\CarImageService;
use Illuminate\Support\Facades\Storage;

class CarImages extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['image_path', 'position'];

    // Accessor: devuelve la URL pública de la imagen.
    // - "placeholder": imagen generada al vuelo para vehículos sin foto (CarImageService::render).
    // - Empieza por "http": URL externa, se usa tal cual.
    // - En otro caso: archivo subido al disco public (servido en /storage/...).
    public function getUrlAttribute(): string
    {
        if ($this->isPlaceholder()) {
            return route('cars.placeholder', $this->car_id);
        }

        return str_starts_with($this->image_path, 'http')
            ? $this->image_path
            : Storage::url($this->image_path);
    }

    public function isPlaceholder(): bool
    {
        return $this->image_path === CarImageService::PLACEHOLDER;
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }
}
