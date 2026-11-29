<?php

// Importes de una reserva y manejo desde el código de la tabla pivote rental_extra
// (cantidad, precio acordado y subtotal), del seguro congelado y de la factura.

use App\Models\Car;
use App\Models\Extra;
use App\Models\Insurance;
use App\Models\Invoice;
use App\Models\Rental;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->car    = Car::factory()->published()->create(['daily_rate' => 50, 'deposit' => 300]);
    $this->rental = Rental::factory()->create([
        'car_id'     => $this->car->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date'   => now()->addDays(13)->toDateString(), // 4 días
    ]);
    $this->gps   = Extra::factory()->create(['code' => 'GPS', 'price' => 5, 'pricing_type' => 'per_day', 'max_quantity' => 1]);
    $this->seat  = Extra::factory()->create(['code' => 'SEAT', 'price' => 6, 'pricing_type' => 'per_day', 'max_quantity' => 2]);
    $this->chain = Extra::factory()->perRental()->create(['code' => 'CHAINS', 'price' => 15]);
});

// ── EXTRAS (pivote rental_extra) ───────────────────────────────────────────────

test('addExtra guarda cantidad, tarifa, precio acordado y subtotal en el pivote', function () {
    $this->rental->addExtra($this->seat, 2);

    $pivot = $this->rental->extras()->first()->pivot;
    expect($pivot->quantity)->toBe(2)
        ->and($pivot->pricing_type)->toBe('per_day')
        ->and((float) $pivot->unit_price)->toBe(6.0)
        ->and((float) $pivot->subtotal)->toBe(48.0); // 6 € × 2 uds × 4 días
});

test('los extras por alquiler no se multiplican por los días', function () {
    $this->rental->addExtra($this->chain);

    expect((float) $this->rental->extras()->first()->pivot->subtotal)->toBe(15.0);
});

test('addExtra recalcula el total de la reserva sin incluir la fianza', function () {
    $this->rental->addExtra($this->gps);
    $this->rental->addExtra($this->chain);

    $rental = $this->rental->fresh();
    expect((float) $rental->base_amount)->toBe(200.0)       // 50 € × 4 días
        ->and((float) $rental->extras_amount)->toBe(35.0)   // GPS 20 + cadenas 15
        ->and((float) $rental->total_price)->toBe(235.0)
        ->and((float) $rental->deposit_amount)->toBe(300.0);
});

test('cambiar la cantidad respeta el precio acordado aunque el catálogo suba', function () {
    $this->rental->addExtra($this->seat, 1);
    $this->seat->update(['price' => 10]);

    $this->rental->addExtra($this->seat, 2);

    $pivot = $this->rental->extras()->first()->pivot;
    expect((float) $pivot->unit_price)->toBe(6.0)
        ->and((float) $pivot->subtotal)->toBe(48.0)
        ->and($this->rental->extras()->count())->toBe(1);
});

test('un extra nuevo se contrata al precio de catálogo vigente', function () {
    $this->gps->update(['price' => 7]);

    $this->rental->addExtra($this->gps);

    expect((float) $this->rental->extras()->first()->pivot->unit_price)->toBe(7.0);
});

test('addExtra rechaza cantidades fuera de rango y extras inactivos', function () {
    expect(fn () => $this->rental->addExtra($this->gps, 2))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->rental->addExtra($this->gps, 0))->toThrow(InvalidArgumentException::class);

    $this->gps->update(['is_active' => false]);
    expect(fn () => $this->rental->addExtra($this->gps))->toThrow(InvalidArgumentException::class)
        ->and($this->rental->extras()->count())->toBe(0);
});

test('removeExtra quita el extra y recalcula el total', function () {
    $this->rental->addExtra($this->gps);
    $this->rental->addExtra($this->chain);

    $this->rental->removeExtra($this->gps);

    expect($this->rental->extras()->pluck('code')->all())->toBe(['CHAINS'])
        ->and((float) $this->rental->fresh()->total_price)->toBe(215.0);
});

// ── SEGURO ─────────────────────────────────────────────────────────────────────

test('applyInsurance congela precio diario y franquicia del seguro', function () {
    $premium = Insurance::factory()->create(['daily_price' => 22, 'deductible' => 0]);

    $this->rental->applyInsurance($premium);
    $premium->update(['daily_price' => 30]);

    $rental = $this->rental->fresh();
    expect($rental->insurance_id)->toBe($premium->id)
        ->and((float) $rental->insurance_daily_rate)->toBe(22.0)
        ->and((float) $rental->insurance_amount)->toBe(88.0)
        ->and((float) $rental->total_price)->toBe(288.0);
});

test('applyInsurance(null) quita el seguro', function () {
    $this->rental->applyInsurance(Insurance::factory()->create(['daily_price' => 12, 'deductible' => 400]));
    $this->rental->applyInsurance(null);

    $rental = $this->rental->fresh();
    expect($rental->insurance_id)->toBeNull()
        ->and((float) $rental->insurance_amount)->toBe(0.0)
        ->and((float) $rental->insurance_deductible)->toBe(0.0)
        ->and((float) $rental->total_price)->toBe(200.0);
});

// ── FACTURA ────────────────────────────────────────────────────────────────────

test('issueFor desglosa base e IVA del total de la reserva', function () {
    $this->rental->addExtra($this->chain); // total 215 €

    $invoice = Invoice::issueFor($this->rental->fresh());

    expect($invoice->number)->toBe('FAC-' . now()->year . '-000001')
        ->and((float) $invoice->total)->toBe(215.0)
        ->and((float) $invoice->base_amount)->toBe(177.69)
        ->and((float) $invoice->tax_amount)->toBe(37.31)
        ->and((float) $invoice->tax_rate)->toBe(21.0)
        ->and($invoice->rental->id)->toBe($this->rental->id)
        ->and($this->rental->fresh()->invoice->id)->toBe($invoice->id);
});

test('una reserva solo se factura una vez y la numeración es correlativa', function () {
    $first  = Invoice::issueFor($this->rental);
    $again  = Invoice::issueFor($this->rental->fresh());
    $second = Invoice::issueFor(Rental::factory()->create(['car_id' => $this->car->id, 'start_date' => now()->addDays(30)->toDateString(), 'end_date' => now()->addDays(31)->toDateString()]));

    expect($again->id)->toBe($first->id)
        ->and(Invoice::count())->toBe(2)
        ->and($second->number)->toBe('FAC-' . now()->year . '-000002');
});

test('la numeración de facturas se reinicia cada año', function () {
    Invoice::factory()->create(['number' => 'FAC-2025-000041']);

    expect(Invoice::nextNumber(2025))->toBe('FAC-2025-000042')
        ->and(Invoice::nextNumber(2027))->toBe('FAC-2027-000001');
});

test('la factory de facturas es coherente con su reserva', function () {
    $invoice = Invoice::factory()->create();

    expect((float) $invoice->total)->toBe((float) $invoice->rental->total_price)
        ->and(round((float) $invoice->base_amount + (float) $invoice->tax_amount, 2))->toBe((float) $invoice->total);
});
