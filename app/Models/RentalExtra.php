<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

// Fila de la tabla pivote rental_extra: qué extra se contrató en una reserva,
// cuántas unidades y a qué precio (congelado en el momento de reservar).
class RentalExtra extends Pivot
{
    public const COLUMNS = ['quantity', 'pricing_type', 'unit_price', 'subtotal'];

    protected $table = 'rental_extra';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'quantity'   => 'integer',
            'unit_price' => 'decimal:2',
            'subtotal'   => 'decimal:2',
        ];
    }
}
