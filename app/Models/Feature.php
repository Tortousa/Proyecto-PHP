<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Equipamiento de serie de un vehículo (ABS, climatizador, Bluetooth...).
// Es una característica del coche, no algo que el cliente contrata (eso es Extra).
class Feature extends Model
{
    use HasFactory;

    public $timestamps = false;

    public const CATEGORIES = [
        'seguridad'  => 'Seguridad',
        'confort'    => 'Confort',
        'multimedia' => 'Multimedia',
        'conduccion' => 'Conducción',
    ];

    protected $fillable = ['slug', 'name', 'category'];

    public function cars(): BelongsToMany
    {
        return $this->belongsToMany(Car::class);
    }
}
