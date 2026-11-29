<?php

// Validación de los formularios web con FormRequest: entrega, devolución, órdenes de taller y contraseñas.

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    Event::fake();

    $this->branch   = Branch::factory()->create();
    $this->agent    = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $this->mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $this->car      = Car::factory()->published()->create(['branch_id' => $this->branch->id, 'mileage' => 40000]);
});

// ── ENTREGA ────────────────────────────────────────────────────────────────────

test('la entrega exige ambas firmas y un kilometraje válido', function (array $payload, array $errors) {
    $rental = Rental::factory()->status('confirmed')->create(['car_id' => $this->car->id]);

    $this->actingAs($this->agent)
        ->patch(route('rentals.handover', $rental), $payload)
        ->assertSessionHasErrors($errors);

    expect($rental->fresh()->status)->toBe('confirmed');
})->with([
    'vacío'           => [[], ['customer_signature', 'staff_signature', 'start_mileage']],
    'km negativo'     => [['customer_signature' => 'Ana', 'staff_signature' => 'Luis', 'start_mileage' => -1], ['start_mileage']],
    'km no numérico'  => [['customer_signature' => 'Ana', 'staff_signature' => 'Luis', 'start_mileage' => 'mucho'], ['start_mileage']],
    'firma muy larga' => [['customer_signature' => str_repeat('a', 256), 'staff_signature' => 'Luis', 'start_mileage' => 1], ['customer_signature']],
]);

test('la entrega válida activa la reserva y genera el contrato', function () {
    $rental = Rental::factory()->status('confirmed')->create(['car_id' => $this->car->id]);

    $this->actingAs($this->agent)
        ->patch(route('rentals.handover', $rental), [
            'customer_signature' => 'Ana Pérez',
            'staff_signature'    => 'Luis Gómez',
            'start_mileage'      => 40000,
        ])
        ->assertSessionHasNoErrors();

    $rental->refresh();
    expect($rental->status)->toBe('active')
        ->and($rental->contract_number)->toStartWith('ALQ-')
        ->and($rental->start_mileage)->toBe(40000);
});

// ── DEVOLUCIÓN ─────────────────────────────────────────────────────────────────

test('la devolución exige firmas y no acepta menos km que en la entrega', function () {
    $rental = Rental::factory()->status('active')->create(['car_id' => $this->car->id, 'start_mileage' => 40000]);

    $this->actingAs($this->agent)
        ->patch(route('rentals.return', $rental), [])
        ->assertSessionHasErrors(['customer_signature', 'staff_signature', 'end_mileage']);

    $this->actingAs($this->agent)
        ->patch(route('rentals.return', $rental), [
            'customer_signature' => 'Ana', 'staff_signature' => 'Luis', 'end_mileage' => 39999,
        ])
        ->assertSessionHasErrors(['end_mileage' => __('Return mileage cannot be lower than the handover mileage.')]);

    expect($rental->fresh()->status)->toBe('active');
});

test('la devolución válida cierra la reserva y actualiza el kilometraje del coche', function () {
    $rental = Rental::factory()->status('active')->create(['car_id' => $this->car->id, 'start_mileage' => 40000]);

    $this->actingAs($this->agent)
        ->patch(route('rentals.return', $rental), [
            'customer_signature' => 'Ana', 'staff_signature' => 'Luis', 'end_mileage' => 40350,
        ])
        ->assertSessionHasNoErrors();

    expect($rental->fresh()->status)->toBe('completed')
        ->and($rental->fresh()->return_customer_signature)->toBe('Ana')
        ->and($this->car->fresh()->mileage)->toBe(40350);
});

// ── ÓRDENES DE TALLER ──────────────────────────────────────────────────────────

test('la orden de taller valida coche, tipo, descripción y fechas', function (array $payload, array $errors) {
    $this->actingAs($this->mechanic)
        ->post(route('work-orders.store'), $payload)
        ->assertSessionHasErrors($errors);

    expect(WorkOrder::count())->toBe(0);
})->with([
    'vacío'            => [[], ['car_id', 'type', 'description']],
    'coche inexistente'=> [['car_id' => 999999, 'type' => 'breakdown', 'description' => 'x'], ['car_id']],
    'tipo inválido'    => [['type' => 'magia', 'description' => 'x'], ['type']],
    'fechas invertidas'=> [['type' => 'breakdown', 'description' => 'x', 'start_date' => '2026-12-10', 'end_date' => '2026-12-01'], ['end_date']],
    'km negativo'      => [['type' => 'breakdown', 'description' => 'x', 'odometer' => -5], ['odometer']],
]);

test('el mecánico registra una orden válida y queda asignado', function () {
    $type = array_key_first(WorkOrder::TYPES);

    $this->actingAs($this->mechanic)
        ->post(route('work-orders.store'), [
            'car_id' => $this->car->id, 'type' => $type, 'description' => 'Ruido en frenos',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-03',
        ])
        ->assertSessionHasNoErrors();

    $order = WorkOrder::firstOrFail();
    expect($order->assigned_to_id)->toBe($this->mechanic->id)
        ->and($order->status)->toBe('open');
});

test('actualizar una orden valida estado y coste', function () {
    $order = WorkOrder::factory()->create(['car_id' => $this->car->id]);

    $this->actingAs($this->mechanic)
        ->patch(route('work-orders.update', $order), ['status' => 'open', 'cost' => -10])
        ->assertSessionHasErrors(['status', 'cost']);

    $this->actingAs($this->mechanic)
        ->patch(route('work-orders.update', $order), ['status' => 'completed', 'findings' => 'Pastillas cambiadas', 'cost' => 120.5])
        ->assertSessionHasNoErrors();

    expect($order->fresh()->status)->toBe('completed')
        ->and((float) $order->fresh()->cost)->toBe(120.5);
});

// ── CONTRASEÑAS ────────────────────────────────────────────────────────────────

test('cambiar la contraseña valida en su propia bolsa de errores', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('password.update'), [
            'current_password' => 'incorrecta', 'password' => 'nueva-segura-123', 'password_confirmation' => 'otra',
        ])
        ->assertSessionHasErrorsIn('updatePassword', ['current_password', 'password'])
        ->assertRedirect(route('profile.edit'));
});

test('restablecer la contraseña exige token, email y confirmación', function () {
    $this->post(route('password.store'), [])
        ->assertSessionHasErrors(['token', 'email', 'password']);

    $this->post(route('password.store'), [
        'token' => 'x', 'email' => 'no-es-email', 'password' => 'nueva-segura-123', 'password_confirmation' => 'otra',
    ])->assertSessionHasErrors(['email', 'password']);
});

// ── MENSAJES EN ESPAÑOL ────────────────────────────────────────────────────────

test('los errores salen en español con el nombre del campo traducido', function () {
    app()->setLocale('es');
    $rental = Rental::factory()->status('confirmed')->create(['car_id' => $this->car->id]);

    $this->actingAs($this->agent)
        ->withSession(['locale' => 'es'])
        ->patch(route('rentals.handover', $rental), [])
        ->assertSessionHasErrors(['customer_signature' => 'El campo firma del cliente es obligatorio.']);
});
