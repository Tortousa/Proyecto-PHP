<?php

// La base de datos protege la coherencia aunque falle la validación de la aplicación
// (claves únicas, foráneas y restricciones CHECK), y el seeder genera datos reproducibles.

use App\Models\Branch;
use App\Models\Car;
use App\Models\Extra;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Event::fake();
});

// ── RESTRICCIONES CHECK ────────────────────────────────────────────────────────

// Las restricciones CHECK las crea la migración 2026_11_29_000002 solo en MySQL/MariaDB y PostgreSQL:
// SQLite no permite añadirlas a tablas ya creadas. Los tests se ejecutan con MySQL (phpunit.xml);
// si alguien los lanza con SQLite estos 4 se omiten con el motivo, en vez de fallar.
const SKIP_CHECK_REASON = 'SQLite no tiene las restricciones CHECK de la migración add_check_constraints';

function checkConstraintsUnsupported(): bool
{
    return DB::getDriverName() === 'sqlite';
}

test('la BD rechaza una reserva con la devolución antes de la recogida', function () {
    $rental = Rental::factory()->create();

    expect(fn () => DB::table('rentals')->where('id', $rental->id)
        ->update(['end_date' => $rental->start_date->copy()->subDay()]))
        ->toThrow(QueryException::class);
})->skip(fn () => checkConstraintsUnsupported(), SKIP_CHECK_REASON);

test('la BD rechaza importes negativos y tarifas a cero', function () {
    $rental = Rental::factory()->create();
    $car    = $rental->car;

    expect(fn () => DB::table('rentals')->where('id', $rental->id)->update(['total_price' => -1]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('rentals')->where('id', $rental->id)->update(['deposit_amount' => -50]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('cars')->where('id', $car->id)->update(['daily_rate' => 0]))->toThrow(QueryException::class);
})->skip(fn () => checkConstraintsUnsupported(), SKIP_CHECK_REASON);

test('la BD rechaza extras contratados con cantidad cero', function () {
    $rental = Rental::factory()->create();
    $extra  = Extra::factory()->create();

    expect(fn () => DB::table('rental_extra')->insert([
        'rental_id' => $rental->id, 'extra_id' => $extra->id, 'quantity' => 0,
        'pricing_type' => 'per_day', 'unit_price' => 5, 'subtotal' => 0,
    ]))->toThrow(QueryException::class);
})->skip(fn () => checkConstraintsUnsupported(), SKIP_CHECK_REASON);

test('la BD rechaza un kilometraje de devolución menor que el de entrega', function () {
    $rental = Rental::factory()->create(['start_mileage' => 1000]);

    expect(fn () => DB::table('rentals')->where('id', $rental->id)->update(['end_mileage' => 999]))
        ->toThrow(QueryException::class);
})->skip(fn () => checkConstraintsUnsupported(), SKIP_CHECK_REASON);

// ── CLAVES ÚNICAS Y FORÁNEAS ───────────────────────────────────────────────────

test('la matrícula, el código de sucursal y el número de factura son únicos', function () {
    $car     = Car::factory()->create(['plate' => '1111AAA']);
    $branch  = Branch::factory()->create(['code' => 'DUP01']);
    $invoice = Invoice::factory()->create();

    expect(fn () => Car::factory()->create(['plate' => '1111AAA']))->toThrow(QueryException::class)
        ->and(fn () => Branch::factory()->create(['code' => 'DUP01']))->toThrow(QueryException::class)
        ->and(fn () => Invoice::factory()->create(['number' => $invoice->number]))->toThrow(QueryException::class);
});

test('una reserva no puede tener dos facturas ni repetir un extra', function () {
    $invoice = Invoice::factory()->create();
    $extra   = Extra::factory()->create();
    $invoice->rental->addExtra($extra);

    expect(fn () => Invoice::factory()->create(['rental_id' => $invoice->rental_id, 'number' => 'FAC-1999-000001']))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::table('rental_extra')->insert([
            'rental_id' => $invoice->rental_id, 'extra_id' => $extra->id, 'quantity' => 1,
            'pricing_type' => 'per_day', 'unit_price' => 1, 'subtotal' => 1,
        ]))->toThrow(QueryException::class);
});

test('no se puede borrar una sucursal con vehículos ni una reserva facturada', function () {
    $invoice = Invoice::factory()->create();
    $branch  = $invoice->rental->car->branch;

    expect(fn () => DB::table('branches')->where('id', $branch->id)->delete())->toThrow(QueryException::class)
        ->and(fn () => DB::table('rentals')->where('id', $invoice->rental_id)->delete())->toThrow(QueryException::class);
});

test('al borrar una sucursal su personal queda sin sucursal', function () {
    $branch = Branch::factory()->create();
    $agent  = User::factory()->agent()->create(['branch_id' => $branch->id]);

    $branch->delete();

    expect($agent->fresh()->branch_id)->toBeNull();
});

// ── SEEDER ─────────────────────────────────────────────────────────────────────

// Huella de los datos generados usando valores naturales (no ids autoincrementales)
function seededFingerprint(): string
{
    return md5(json_encode([
        Car::with(['branch', 'model'])->orderBy('plate')->get()
            ->map(fn ($c) => [$c->plate, $c->vin, (string) $c->daily_rate, $c->branch->code, $c->model->name, $c->features()->pluck('slug')->sort()->values()]),
        Rental::with(['car', 'extras', 'invoice'])->get()->sortBy(fn ($r) => $r->car->plate . $r->start_date)->values()
            ->map(fn ($r) => [$r->car->plate, $r->days, (string) $r->total_price, $r->status, $r->extras->pluck('code')->sort()->values(), $r->invoice?->number]),
        User::orderBy('email')->pluck('email'),
    ]));
}

test('el seeder crea sucursales, flota, personal y reservas coherentes', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Branch::count())->toBe(5)
        ->and(Car::count())->toBe(50)
        ->and(User::staff()->count())->toBe(19)
        ->and(User::where('rol', User::ADMIN)->count())->toBe(1)
        ->and(Rental::count())->toBe(12)
        ->and(DB::table('rental_extra')->count())->toBeGreaterThanOrEqual(12)
        ->and(Invoice::count())->toBe(Rental::where('status', 'completed')->count());

    // Todos los importes cuadran: total = base + seguro + extras (pivote) y la fianza va aparte
    Rental::with('extras')->get()->each(function (Rental $rental) {
        expect(round((float) $rental->base_amount + (float) $rental->insurance_amount + (float) $rental->extras_amount, 2))
            ->toBe((float) $rental->total_price)
            ->and(round($rental->extras->sum(fn ($e) => (float) $e->pivot->subtotal), 2))->toBe((float) $rental->extras_amount);
    });

    // Cada empleado pertenece a una sucursal; los clientes no
    expect(User::staff()->whereNull('branch_id')->count())->toBe(0)
        ->and(User::customers()->whereNotNull('branch_id')->count())->toBe(0);
});

test('el seeder es reproducible: dos ejecuciones generan los mismos datos', function () {
    $this->seed(DatabaseSeeder::class);
    $first = seededFingerprint();

    // Vaciamos lo que crea el seeder (DELETE, no TRUNCATE, para no salir de la transacción del test)
    Schema::disableForeignKeyConstraints();
    foreach (['invoices', 'rental_extra', 'rentals', 'car_feature', 'car_images', 'favourite_cars', 'work_orders',
        'cars', 'users', 'branches', 'cities', 'states', 'models', 'makers', 'car_types', 'fuel_types', 'extras', 'insurances'] as $table) {
        DB::table($table)->delete();
    }
    Schema::enableForeignKeyConstraints();

    $this->seed(DatabaseSeeder::class);

    expect(seededFingerprint())->toBe($first);
});
