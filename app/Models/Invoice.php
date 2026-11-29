<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Factura de un alquiler. Los importes de la reserva ya incluyen IVA:
// total = rental.total_price, base = total / (1 + IVA), cuota = total - base.
class Invoice extends Model
{
    use HasFactory;

    public const DEFAULT_TAX_RATE = 21.0;

    protected $fillable = [
        'rental_id', 'number', 'issued_at', 'base_amount', 'tax_rate', 'tax_amount', 'total', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at'   => 'date',
            'base_amount' => 'decimal:2',
            'tax_rate'    => 'decimal:2',
            'tax_amount'  => 'decimal:2',
            'total'       => 'decimal:2',
            'paid_at'     => 'datetime',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    // Emite la factura de una reserva con numeración correlativa por año.
    // Si ya tiene factura, la devuelve (una reserva solo se factura una vez).
    public static function issueFor(Rental $rental, float $taxRate = self::DEFAULT_TAX_RATE): self
    {
        if ($rental->invoice) {
            return $rental->invoice;
        }

        $total = round((float) $rental->total_price, 2);
        $base  = round($total / (1 + $taxRate / 100), 2);

        return $rental->invoice()->create([
            'number'      => self::nextNumber(),
            'issued_at'   => now()->toDateString(),
            'base_amount' => $base,
            'tax_rate'    => $taxRate,
            'tax_amount'  => round($total - $base, 2),
            'total'       => $total,
            'paid_at'     => $rental->paid_at,
        ]);
    }

    // FAC-{año}-{secuencia de 6 dígitos}, reiniciando la secuencia cada año
    public static function nextNumber(?int $year = null): string
    {
        $year   = $year ?? (int) now()->format('Y');
        $prefix = "FAC-{$year}-";
        $last   = self::where('number', 'like', $prefix . '%')->orderByDesc('number')->value('number');
        $next   = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
