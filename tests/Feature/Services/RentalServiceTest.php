<?php

// RentalService (ciclo de vida de una reserva) y WorkOrderService (taller).

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\RentalService;
use App\Services\WorkOrderService;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

beforeEach(function () {
    Event::fake();

    $this->service  = app(RentalService::class);
    $this->branch   = Branch::factory()->create();
    $this->customer = User::factory()->create();
    $this->agent    = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $this->car      = Car::factory()->published()->create([
        'branch_id' => $this->branch->id, 'daily_rate' => 50, 'deposit' => 250, 'mileage' => 10000,
    ]);
});

// ── Solicitud ─────────────────────────────────────────────────────────────────

test('request congela tarifa y fianza y cuenta los días incluidos', function () {
    $rental = $this->service->request($this->customer, $this->car, '2027-02-01', '2027-02-03');

    expect($rental->days)->toBe(3)
        ->and((float) $rental->total_price)->toBe(150.0)
        ->and((float) $rental->deposit_amount)->toBe(250.0)
        ->and($rental->status)->toBe('requested')
        ->and($rental->pickup_branch_id)->toBe($this->branch->id);
});

test('no se puede reservar un coche que está en el taller esas fechas', function () {
    WorkOrder::factory()->create(['car_id' => $this->car->id, 'start_date' => '2027-02-02', 'end_date' => '2027-02-04']);

    expect(fn () => $this->service->request($this->customer, $this->car, '2027-02-01', '2027-02-02'))
        ->toThrow(ValidationException::class, __('The vehicle is in the workshop on those dates.'));

    // Fuera del periodo de taller sí
    expect($this->service->request($this->customer, $this->car, '2027-02-05', '2027-02-06'))->toBeInstanceOf(Rental::class);
});

test('al completar la orden de taller el coche vuelve a poder reservarse', function () {
    $order = WorkOrder::factory()->create(['car_id' => $this->car->id, 'start_date' => '2027-02-01', 'end_date' => null]);

    expect(fn () => $this->service->request($this->customer, $this->car, '2027-03-01', '2027-03-02'))
        ->toThrow(ValidationException::class);

    app(WorkOrderService::class)->progress($order, User::factory()->mechanic()->create(), ['status' => 'completed']);

    expect($this->service->request($this->customer, $this->car, '2027-03-01', '2027-03-02'))->toBeInstanceOf(Rental::class);
});

test('desde la web, reservar un coche en el taller muestra el error en la fecha', function () {
    WorkOrder::factory()->create(['car_id' => $this->car->id, 'start_date' => now()->addDays(2)->toDateString(), 'end_date' => now()->addDays(4)->toDateString()]);

    $this->actingAs($this->customer)
        ->post(route('rentals.store', $this->car), [
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date'   => now()->addDays(5)->toDateString(),
        ])
        ->assertSessionHasErrors(['start_date' => __('The vehicle is in the workshop on those dates.')]);

    expect(Rental::count())->toBe(0);
});

// ── Transiciones de estado ────────────────────────────────────────────────────

test('cada acción solo se permite en su estado; si no, 409', function (string $status, Closure $action) {
    $rental = Rental::factory()->status($status)->create(['car_id' => $this->car->id, 'start_mileage' => 10000]);

    expect(fn () => $action($this->service, $rental, $this->agent))->toThrow(ConflictHttpException::class);
})->with([
    'confirmar una activa'     => ['active', fn ($s, $r, $u) => $s->decide($r, $u, 'confirmed')],
    'cancelar una confirmada'  => ['confirmed', fn ($s, $r) => $s->cancel($r)],
    'entregar una solicitada'  => ['requested', fn ($s, $r, $u) => $s->handover($r, $u, ['customer_signature' => 'a', 'staff_signature' => 'b', 'start_mileage' => 1])],
    'devolver una confirmada'  => ['confirmed', fn ($s, $r, $u) => $s->returnVehicle($r, $u, ['customer_signature' => 'a', 'staff_signature' => 'b', 'end_mileage' => 10001])],
]);

test('la web responde 409 si se intenta entregar una reserva sin confirmar', function () {
    $rental = Rental::factory()->create(['car_id' => $this->car->id]);

    $this->actingAs($this->agent)
        ->patch(route('rentals.handover', $rental), ['customer_signature' => 'a', 'staff_signature' => 'b', 'start_mileage' => 1])
        ->assertStatus(409);
});

test('entrega y devolución: contrato, fianza, sucursal de destino y factura', function () {
    $destination = Branch::factory()->create();
    $rental = Rental::factory()->status('confirmed')->create([
        'car_id' => $this->car->id, 'return_branch_id' => $destination->id,
    ]);

    $this->service->handover($rental, $this->agent, ['customer_signature' => 'Ana', 'staff_signature' => 'Luis', 'start_mileage' => 10000]);
    expect($rental->status)->toBe('active')
        ->and($rental->deposit_status)->toBe('held')
        ->and($rental->contract_number)->toBe('ALQ-' . now()->format('Ymd') . '-' . str_pad((string) $rental->id, 6, '0', STR_PAD_LEFT));

    $rental = $this->service->returnVehicle($rental, $this->agent, ['customer_signature' => 'Ana', 'staff_signature' => 'Luis', 'end_mileage' => 10420]);
    expect($rental->status)->toBe('completed')
        ->and($rental->deposit_status)->toBe('returned')
        ->and($rental->invoice)->not->toBeNull()
        ->and((float) $rental->invoice->total)->toBe((float) $rental->total_price)
        ->and($this->car->fresh()->mileage)->toBe(10420)
        ->and($this->car->fresh()->branch_id)->toBe($destination->id);
});

// ── WorkOrderService ──────────────────────────────────────────────────────────

test('WorkOrderService abre la orden asignada al mecánico y la cierra con fecha', function () {
    $mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $service  = app(WorkOrderService::class);

    $order = $service->open($mechanic, $this->car, ['type' => 'breakdown', 'description' => 'No arranca']);
    expect($order->assigned_to_id)->toBe($mechanic->id)
        ->and($order->start_date->toDateString())->toBe(now()->toDateString())
        ->and($order->status)->toBe('open');

    $service->progress($order, $mechanic, ['status' => 'completed', 'findings' => 'Batería', 'cost' => 95]);
    expect($order->fresh()->status)->toBe('completed')
        ->and($order->fresh()->completed_at)->not->toBeNull()
        ->and($order->fresh()->findings)->toBe('Batería');
});

test('si la abre el gerente queda sin asignar y la asume el primer mecánico que la trabaja', function () {
    $manager  = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $service  = app(WorkOrderService::class);

    $order = $service->open($manager, $this->car, ['type' => 'maintenance', 'description' => 'Revisión anual']);
    expect($order->assigned_to_id)->toBeNull();

    $service->progress($order, $mechanic, ['status' => 'in_progress']);
    expect($order->fresh()->assigned_to_id)->toBe($mechanic->id);
});
