<?php

// Scopes de disponibilidad y visibilidad: Rental::overlapping / visibleTo,
// WorkOrder::blocking / blockingBetween / visibleTo y Car::availableBetween.

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->branch = Branch::factory()->create();
    $this->other  = Branch::factory()->create();
    $this->car    = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
});

// ── Rental::overlapping ───────────────────────────────────────────────────────

test('overlapping detecta solapes parciales, totales y en los bordes', function (string $start, string $end, bool $overlaps) {
    Rental::factory()->between('2027-03-10', '2027-03-15')->create(['car_id' => $this->car->id]);

    expect(Rental::overlapping($start, $end)->exists())->toBe($overlaps);
})->with([
    'antes'            => ['2027-03-01', '2027-03-09', false],
    'termina el 1.º día'=> ['2027-03-05', '2027-03-10', true],
    'dentro'           => ['2027-03-11', '2027-03-12', true],
    'la envuelve'      => ['2027-03-01', '2027-03-31', true],
    'empieza el último'=> ['2027-03-15', '2027-03-20', true],
    'después'          => ['2027-03-16', '2027-03-20', false],
]);

test('overlapping ignora las reservas canceladas, rechazadas y completadas', function () {
    foreach (['cancelled', 'rejected', 'completed'] as $status) {
        Rental::factory()->between('2027-03-10', '2027-03-15')->status($status)->create(['car_id' => $this->car->id]);
    }

    expect(Rental::overlapping('2027-03-10', '2027-03-15')->exists())->toBeFalse();
});

// ── Rental::visibleTo ─────────────────────────────────────────────────────────

test('visibleTo: admin todas, personal las de su sucursal, cliente las suyas', function () {
    $customer = User::factory()->create();
    $mine     = Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $customer->id]);
    $local    = Rental::factory()->between('2027-05-01', '2027-05-02')->create(['car_id' => $this->car->id]);
    $remote   = Rental::factory()->create(['car_id' => Car::factory()->create(['branch_id' => $this->other->id])->id]);

    $ids = fn (User $user) => Rental::visibleTo($user)->pluck('id')->sort()->values()->all();

    expect($ids(User::factory()->admin()->create()))->toBe(collect([$mine, $local, $remote])->pluck('id')->sort()->values()->all())
        ->and($ids(User::factory()->agent()->create(['branch_id' => $this->branch->id])))->toBe([$mine->id, $local->id])
        ->and($ids($customer))->toBe([$mine->id])
        ->and($ids(User::factory()->mechanic()->create(['branch_id' => $this->branch->id])))->toBe([]);
});

// ── WorkOrder::blockingBetween ────────────────────────────────────────────────

test('blockingBetween: las órdenes abiertas retienen el coche; sin fecha de fin, hasta cerrarse', function () {
    WorkOrder::factory()->create(['car_id' => $this->car->id, 'start_date' => '2027-04-01', 'end_date' => '2027-04-03']);
    WorkOrder::factory()->create(['car_id' => $this->car->id, 'start_date' => '2027-06-01', 'end_date' => null]);
    WorkOrder::factory()->completed()->create(['car_id' => $this->car->id, 'start_date' => '2027-05-01', 'end_date' => '2027-05-05']);

    expect(WorkOrder::blockingBetween('2027-04-02', '2027-04-02')->exists())->toBeTrue()
        ->and(WorkOrder::blockingBetween('2027-04-04', '2027-04-30')->exists())->toBeFalse()
        ->and(WorkOrder::blockingBetween('2027-05-02', '2027-05-03')->exists())->toBeFalse() // completada
        ->and(WorkOrder::blockingBetween('2028-01-01', '2028-01-05')->exists())->toBeTrue()  // abierta sin fin
        ->and(WorkOrder::blocking()->count())->toBe(2);
});

test('WorkOrder::visibleTo: el personal ve solo las órdenes de los coches de su sucursal', function () {
    $local  = WorkOrder::factory()->create(['car_id' => $this->car->id]);
    $remote = WorkOrder::factory()->create(['car_id' => Car::factory()->create(['branch_id' => $this->other->id])->id]);

    $mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);

    expect(WorkOrder::visibleTo($mechanic)->pluck('id')->all())->toBe([$local->id])
        ->and(WorkOrder::visibleTo(User::factory()->admin()->create())->count())->toBe(2);
});

// ── Car::availableBetween ─────────────────────────────────────────────────────

test('availableBetween excluye coches reservados o en el taller en esas fechas', function () {
    $booked   = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
    $workshop = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
    Rental::factory()->between('2027-07-10', '2027-07-12')->create(['car_id' => $booked->id]);
    WorkOrder::factory()->create(['car_id' => $workshop->id, 'start_date' => '2027-07-11', 'end_date' => '2027-07-11']);

    $free = Car::availableBetween('2027-07-11', '2027-07-11')->pluck('id');
    expect($free->all())->toBe([$this->car->id]);

    // Fuera de esas fechas los tres están libres
    expect(Car::availableBetween('2027-07-20', '2027-07-21')->count())->toBe(3);
});

test('la API filtra el catálogo por disponibilidad y valida las fechas', function () {
    $booked = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
    Rental::factory()->between('2027-07-10', '2027-07-12')->create(['car_id' => $booked->id]);

    $this->getJson('/api/cars?start_date=2027-07-11&end_date=2027-07-11')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->car->id);

    $this->getJson('/api/cars?start_date=2027-07-11')->assertUnprocessable()->assertJsonValidationErrors('end_date');
    $this->getJson('/api/cars?start_date=2027-07-11&end_date=2027-07-01')->assertJsonValidationErrors('end_date');
});
