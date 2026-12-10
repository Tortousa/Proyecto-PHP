<?php

// Ciclo de vida de una reserva y operativa de sucursal (taller y personal).

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->branch   = Branch::factory()->create();
    $this->customer = User::factory()->create();
    $this->car      = Car::factory()->published()->create([
        'branch_id'  => $this->branch->id,
        'daily_rate' => 55,
        'deposit'    => 300,
        'mileage'    => 60000,
    ]);
});

// ── SOLICITUD ──────────────────────────────────────────────────────────────────

test('cliente crea una solicitud con tarifa congelada, días inclusivos y fianza aparte', function () {
    $this->actingAs($this->customer)
        ->post(route('rentals.store', $this->car), [
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date'   => now()->addDays(12)->toDateString(),
        ])
        ->assertRedirect(route('rentals.index'));

    $rental = Rental::firstOrFail();
    expect($rental->days)->toBe(3)
        ->and((float) $rental->daily_rate)->toBe(55.0)
        ->and((float) $rental->base_amount)->toBe(165.0)
        ->and((float) $rental->total_price)->toBe(165.0)
        ->and((float) $rental->deposit_amount)->toBe(300.0)
        ->and($rental->pickup_branch_id)->toBe($this->branch->id)
        ->and($rental->return_branch_id)->toBe($this->branch->id)
        ->and($rental->status)->toBe('requested')
        ->and($rental->payment_status)->toBe('unpaid');

    // Un cambio posterior de tarifa no altera la reserva ya hecha
    $this->car->update(['daily_rate' => 99]);
    expect((float) $rental->fresh()->total_price)->toBe(165.0);
});

test('rechaza una solicitud cuando las fechas se solapan con otra reserva activa', function () {
    Rental::factory()->create([
        'car_id'     => $this->car->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date'   => now()->addDays(12)->toDateString(),
        'status'     => 'confirmed',
    ]);

    $this->actingAs(User::factory()->create())
        ->from(route('cars.show', $this->car))
        ->post(route('rentals.store', $this->car), [
            'start_date' => now()->addDays(12)->toDateString(),
            'end_date'   => now()->addDays(14)->toDateString(),
        ])
        ->assertSessionHasErrors('start_date');

    expect(Rental::count())->toBe(1);
});

test('una reserva cancelada o rechazada no bloquea las fechas', function () {
    Rental::factory()->create([
        'car_id'     => $this->car->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date'   => now()->addDays(12)->toDateString(),
        'status'     => 'cancelled',
    ]);

    $this->actingAs($this->customer)
        ->post(route('rentals.store', $this->car), [
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date'   => now()->addDays(12)->toDateString(),
        ])
        ->assertSessionHasNoErrors();

    expect(Rental::count())->toBe(2);
});

test('no se puede reservar un vehículo fuera de catálogo ni siendo empleado', function () {
    $hidden = Car::factory()->unpublished()->create(['branch_id' => $this->branch->id]);
    $dates  = ['start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(2)->toDateString()];

    $this->actingAs($this->customer)->post(route('rentals.store', $hidden), $dates)->assertSessionHasErrors('car');
    // Reservar es cosa de clientes: para un empleado es un permiso (RentalPolicy::create), no un error de datos
    $this->actingAs(User::factory()->agent()->create())->post(route('rentals.store', $this->car), $dates)->assertForbidden();

    expect(Rental::count())->toBe(0);
});

test('la fecha de devolución no puede ser anterior a la de recogida', function () {
    $this->actingAs($this->customer)
        ->post(route('rentals.store', $this->car), [
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date'   => now()->addDays(4)->toDateString(),
        ])
        ->assertSessionHasErrors('end_date');
});

test('el cliente puede cancelar su solicitud pendiente pero no la de otro', function () {
    $mine   = Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $this->customer->id]);
    $others = Rental::factory()->between(now()->addDays(20)->toDateString(), now()->addDays(21)->toDateString())
        ->create(['car_id' => $this->car->id]);

    $this->actingAs($this->customer)->patch(route('rentals.cancel', $mine))->assertRedirect();
    $this->patch(route('rentals.cancel', $others))->assertForbidden();

    expect($mine->fresh()->status)->toBe('cancelled')
        ->and($others->fresh()->status)->toBe('requested');
});

test('las reservas y órdenes de un vehículo dado de baja siguen mostrándose', function () {
    $manager = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $rental  = Rental::factory()->create(['car_id' => $this->car->id]);
    WorkOrder::factory()->create(['car_id' => $this->car->id]);
    $this->car->delete();

    expect($rental->fresh()->car)->not->toBeNull();

    $this->actingAs($manager)->get(route('rentals.index'))
        ->assertOk()
        ->assertSee($this->car->model->name);

    $this->actingAs(User::factory()->mechanic()->create(['branch_id' => $this->branch->id]))
        ->get(route('work-orders.index'))
        ->assertOk();
});

// ── GESTIÓN POR SUCURSAL ───────────────────────────────────────────────────────

test('solo el personal autorizado de la sucursal gestiona solicitudes', function () {
    $rental = Rental::factory()->create(['car_id' => $this->car->id]);

    $this->actingAs(User::factory()->mechanic()->create(['branch_id' => $this->branch->id]))
        ->patch(route('rentals.decision', $rental), ['status' => 'confirmed'])
        ->assertForbidden();

    $this->actingAs(User::factory()->agent()->create())
        ->patch(route('rentals.decision', $rental), ['status' => 'confirmed'])
        ->assertForbidden();

    $this->actingAs(User::factory()->agent()->create(['branch_id' => $this->branch->id]))
        ->patch(route('rentals.decision', $rental), ['status' => 'confirmed'])
        ->assertRedirect();

    expect($rental->fresh()->status)->toBe('confirmed');
});

test('el listado muestra al cliente sus reservas y al agente las de su sucursal', function () {
    $mine    = Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $this->customer->id]);
    $foreign = Rental::factory()->create(['car_id' => Car::factory()->create(['branch_id' => Branch::factory()->create()->id])->id]);
    $agent   = User::factory()->agent()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($this->customer)->get(route('rentals.index'))
        ->assertViewHas('rentals', fn ($r) => $r->contains($mine) && !$r->contains($foreign));

    $this->actingAs($agent)->get(route('rentals.index'))
        ->assertViewHas('rentals', fn ($r) => $r->contains($mine) && !$r->contains($foreign));
});

test('gerente completa aprobación, entrega con contrato y devolución', function () {
    $manager = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $rental  = Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $this->customer->id]);

    $this->actingAs($manager)
        ->patch(route('rentals.decision', $rental), ['status' => 'confirmed'])
        ->assertRedirect();
    $this->patch(route('rentals.handover', $rental), [
        'customer_signature' => 'Cliente de prueba',
        'staff_signature'    => 'Agente de prueba',
        'start_mileage'      => 60000,
    ])->assertRedirect();

    $rental->refresh();
    expect($rental->status)->toBe('active')
        ->and($rental->deposit_status)->toBe('held')
        ->and($rental->contract_number)->toStartWith('ALQ-')
        ->and($rental->customer_signature)->toBe('Cliente de prueba');

    $this->actingAs($this->customer)
        ->get(route('rentals.contract', $rental))
        ->assertOk()
        ->assertSee($rental->contract_number)
        ->assertSee('Cliente de prueba');

    $this->actingAs($manager)
        ->patch(route('rentals.return', $rental), [
            'customer_signature' => 'Cliente al devolver',
            'staff_signature'    => 'Agente de devolución',
            'end_mileage'        => 60120,
        ])->assertRedirect();

    $rental->refresh();
    expect($rental->status)->toBe('completed')
        ->and($rental->end_mileage)->toBe(60120)
        ->and($rental->staff_signature)->toBe('Agente de prueba')
        ->and($rental->return_customer_signature)->toBe('Cliente al devolver')
        ->and($rental->return_staff_signature)->toBe('Agente de devolución')
        ->and($this->car->fresh()->mileage)->toBe(60120);
});

test('la devolución rechaza un kilometraje menor que el de entrega', function () {
    $agent  = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $rental = Rental::factory()->status('active')->create(['car_id' => $this->car->id, 'start_mileage' => 60000]);

    $this->actingAs($agent)
        ->patch(route('rentals.return', $rental), [
            'customer_signature' => 'C', 'staff_signature' => 'S', 'end_mileage' => 59000,
        ])
        ->assertSessionHasErrors('end_mileage');

    expect($rental->fresh()->status)->toBe('active');
});

test('al devolver en otra sucursal el vehículo pasa a pertenecer a ella', function () {
    $returnBranch = Branch::factory()->create();
    $agent        = User::factory()->agent()->create(['branch_id' => $returnBranch->id]);
    $rental       = Rental::factory()->status('active')->create([
        'car_id' => $this->car->id, 'start_mileage' => 60000, 'return_branch_id' => $returnBranch->id,
    ]);

    $this->actingAs($agent)
        ->patch(route('rentals.return', $rental), [
            'customer_signature' => 'C', 'staff_signature' => 'S', 'end_mileage' => 60500,
        ])
        ->assertRedirect();

    expect($this->car->fresh()->branch_id)->toBe($returnBranch->id);
});

// ── TALLER Y PERSONAL ──────────────────────────────────────────────────────────

test('mecánico registra una orden de trabajo de su sucursal, pero no de otra', function () {
    $mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($mechanic)
        ->post(route('work-orders.store'), [
            'car_id'      => $this->car->id,
            'type'        => 'inspection',
            'description' => 'Inspección de seguridad periódica',
            'odometer'    => 60000,
            'start_date'  => now()->addDay()->toDateString(),
            'end_date'    => now()->addDays(2)->toDateString(),
        ])
        ->assertSessionHasNoErrors();

    $this->get(route('work-orders.index'))->assertOk()->assertSee('Workshop and maintenance');

    $order = WorkOrder::firstOrFail();
    expect($order->assigned_to_id)->toBe($mechanic->id)
        ->and($order->start_date->toDateString())->toBe(now()->addDay()->toDateString());

    $remoteCar = Car::factory()->create(['branch_id' => Branch::factory()->create()->id]);
    $this->post(route('work-orders.store'), [
        'car_id' => $remoteCar->id, 'type' => 'breakdown', 'description' => 'Avería fuera de sucursal',
    ])->assertForbidden();

    expect(WorkOrder::count())->toBe(1);
});

test('el mecánico cierra una orden con hallazgos y coste', function () {
    $mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $order    = WorkOrder::factory()->create(['car_id' => $this->car->id]);

    $this->actingAs($mechanic)
        ->patch(route('work-orders.update', $order), ['status' => 'completed', 'findings' => 'Pastillas cambiadas', 'cost' => 120.5])
        ->assertRedirect();

    $order->refresh();
    expect($order->status)->toBe('completed')
        ->and((float) $order->cost)->toBe(120.5)
        ->and($order->completed_at)->not->toBeNull();
});

test('gerente reasigna el rol de personal solo dentro de su sucursal', function () {
    $manager     = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $staff       = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $remoteStaff = User::factory()->mechanic()->create();

    $this->actingAs($manager)
        ->patch(route('office.staff.role', $staff), ['rol' => User::AGENT])
        ->assertRedirect();
    expect($staff->fresh()->rol)->toBe(User::AGENT);
    $this->get(route('office.staff.index'))->assertOk()->assertSee($staff->name)->assertSee($this->branch->name);

    $this->patch(route('office.staff.role', $remoteStaff), ['rol' => User::AGENT])->assertNotFound();
    expect($remoteStaff->fresh()->rol)->toBe(User::MECHANIC);
});

test('si el gerente convierte a un empleado en cliente, deja de pertenecer a la sucursal', function () {
    $manager = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $staff   = User::factory()->agent()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($manager)->patch(route('office.staff.role', $staff), ['rol' => User::CUSTOMER])->assertRedirect();

    expect($staff->fresh()->rol)->toBe(User::CUSTOMER)
        ->and($staff->fresh()->branch_id)->toBeNull();
});
