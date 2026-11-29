<?php

// Tests unitarios de las políticas RentalPolicy, WorkOrderPolicy y BranchPolicy
// (CarPolicy y UserPolicy están en PolicyTest).

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use App\Policies\BranchPolicy;
use App\Policies\RentalPolicy;
use App\Policies\WorkOrderPolicy;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->branch = Branch::factory()->create();
    $this->other  = Branch::factory()->create();

    $this->admin       = User::factory()->admin()->create();
    $this->customer    = User::factory()->create();
    $this->manager     = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $this->agent       = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $this->mechanic    = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $this->remoteAgent = User::factory()->agent()->create(['branch_id' => $this->other->id]);

    $this->car = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
});

// ── RentalPolicy ──────────────────────────────────────────────────────────────

test('RentalPolicy: solo los clientes pueden reservar', function () {
    $policy = new RentalPolicy;

    expect($policy->create($this->customer))->toBeTrue()
        ->and($policy->create($this->admin))->toBeFalse()
        ->and($policy->create($this->agent))->toBeFalse()
        ->and($policy->create($this->mechanic))->toBeFalse();
});

test('RentalPolicy: el cliente ve y cancela solo sus reservas', function () {
    $policy = new RentalPolicy;
    $mine   = Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $this->customer->id]);
    $others = Rental::factory()->create(['car_id' => $this->car->id]);

    expect($policy->view($this->customer, $mine))->toBeTrue()
        ->and($policy->cancel($this->customer, $mine))->toBeTrue()
        ->and($policy->view($this->customer, $others))->toBeFalse()
        ->and($policy->cancel($this->customer, $others))->toBeFalse()
        ->and($policy->manage($this->customer, $mine))->toBeFalse();
});

test('RentalPolicy: gerente y agente gestionan las reservas que pasan por su sucursal', function () {
    $policy = new RentalPolicy;
    $local  = Rental::factory()->create(['car_id' => $this->car->id]);
    // Se recoge en otra sucursal pero se devuelve en la nuestra
    $oneWay = Rental::factory()->create([
        'car_id' => $this->car->id, 'pickup_branch_id' => $this->other->id, 'return_branch_id' => $this->branch->id,
    ]);
    $remote = Rental::factory()->create([
        'car_id' => Car::factory()->create(['branch_id' => $this->other->id])->id,
    ]);

    expect($policy->manage($this->manager, $local))->toBeTrue()
        ->and($policy->manage($this->agent, $oneWay))->toBeTrue()
        ->and($policy->view($this->agent, $local))->toBeTrue()
        ->and($policy->manage($this->agent, $remote))->toBeFalse()
        ->and($policy->manage($this->remoteAgent, $remote))->toBeTrue()
        ->and($policy->manage($this->mechanic, $local))->toBeFalse()
        ->and($policy->manage($this->admin, $remote))->toBeTrue();
});

// ── WorkOrderPolicy ───────────────────────────────────────────────────────────

test('WorkOrderPolicy: gerente y mecánico trabajan en el taller de su sucursal', function () {
    $policy = new WorkOrderPolicy;
    $remoteCar = Car::factory()->create(['branch_id' => $this->other->id]);

    expect($policy->viewAny($this->manager))->toBeTrue()
        ->and($policy->viewAny($this->mechanic))->toBeTrue()
        ->and($policy->viewAny($this->agent))->toBeFalse()
        ->and($policy->viewAny($this->customer))->toBeFalse()
        ->and($policy->create($this->mechanic, $this->car))->toBeTrue()
        ->and($policy->create($this->mechanic, $remoteCar))->toBeFalse()
        ->and($policy->create($this->admin, $remoteCar))->toBeTrue();
});

test('WorkOrderPolicy: una orden completada ya no se modifica', function () {
    $policy = new WorkOrderPolicy;
    $open   = WorkOrder::factory()->create(['car_id' => $this->car->id]);
    $done   = WorkOrder::factory()->completed()->create(['car_id' => $this->car->id]);

    expect($policy->view($this->mechanic, $open))->toBeTrue()
        ->and($policy->update($this->mechanic, $open))->toBeTrue()
        ->and($policy->update($this->mechanic, $done))->toBeFalse()
        ->and($policy->update($this->admin, $done))->toBeFalse();
});

test('WorkOrderPolicy: un mecánico sin sucursal no entra en el taller', function () {
    $loose = User::factory()->create(['rol' => User::MECHANIC, 'branch_id' => null]);

    expect((new WorkOrderPolicy)->viewAny($loose))->toBeFalse();
});

// ── BranchPolicy ──────────────────────────────────────────────────────────────

test('BranchPolicy: solo el gerente gestiona el personal de su sucursal', function () {
    $policy = new BranchPolicy;

    expect($policy->manageStaff($this->manager, $this->branch))->toBeTrue()
        ->and($policy->manageStaff($this->manager, $this->other))->toBeFalse()
        ->and($policy->manageStaff($this->agent, $this->branch))->toBeFalse()
        ->and($policy->manageStaff($this->admin, $this->branch))->toBeFalse();
});

test('BranchPolicy: cambiar el rol de un empleado ajeno da 404 y el propio, 403', function () {
    $policy = new BranchPolicy;

    expect($policy->changeRole($this->manager, $this->branch, $this->agent)->allowed())->toBeTrue();

    $remote = $policy->changeRole($this->manager, $this->branch, $this->remoteAgent);
    expect($remote->denied())->toBeTrue()->and($remote->status())->toBe(404);

    $self = $policy->changeRole($this->manager, $this->branch, $this->manager);
    expect($self->denied())->toBeTrue()->and($self->status())->toBeNull();
});

test('el gerente no puede cambiarse el rol a sí mismo desde la web', function () {
    $this->actingAs($this->manager)
        ->patch(route('office.staff.role', $this->manager), ['rol' => User::AGENT])
        ->assertForbidden();

    expect($this->manager->fresh()->rol)->toBe(User::MANAGER);
});
