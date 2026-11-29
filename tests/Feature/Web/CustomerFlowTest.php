<?php

// Comprobación de cierre del sprint "esqueleto web seguro":
// un usuario se autentica, accede solo a su zona y completa un flujo validado
// con componentes reutilizables (reserva de un vehículo con x-form-date).

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    Event::fake();

    $this->branch   = Branch::factory()->create();
    $this->car      = Car::factory()->published()->create(['branch_id' => $this->branch->id, 'daily_rate' => 40]);
    $this->customer = User::factory()->create(['email' => 'cliente@segundamarcha.test', 'password' => Hash::make('password')]);
});

test('un cliente se autentica, reserva con un formulario validado y solo ve su zona', function () {
    // 1. Autenticación
    $this->post(route('login'), ['email' => 'cliente@segundamarcha.test', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($this->customer);

    // 2. La ficha muestra el formulario de reserva hecho con x-form-date
    $this->get(route('cars.show', $this->car))
        ->assertOk()
        ->assertSee('type="date"', false)
        ->assertSee('name="start_date"', false)
        ->assertSee('name="end_date"', false);

    // 3. Validación: fechas en el pasado o invertidas se rechazan
    $this->from(route('cars.show', $this->car))
        ->post(route('rentals.store', $this->car), [
            'start_date' => now()->subDay()->toDateString(),
            'end_date'   => now()->subDays(3)->toDateString(),
        ])
        ->assertRedirect(route('cars.show', $this->car))
        ->assertSessionHasErrors(['start_date', 'end_date']);
    expect(Rental::count())->toBe(0);

    // 4. Con datos válidos la reserva se crea
    $this->post(route('rentals.store', $this->car), [
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date'   => now()->addDays(6)->toDateString(),
    ])->assertRedirect(route('rentals.index'))->assertSessionHasNoErrors();

    $rental = Rental::firstOrFail();
    expect($rental->customer_id)->toBe($this->customer->id)
        ->and((float) $rental->total_price)->toBe(80.0);

    // 5. Ve su reserva en su zona…
    $this->get(route('rentals.index'))->assertOk()->assertSee($this->car->model->name);

    // 6. …y no puede entrar en las zonas del personal ni de administración
    foreach (['cars.index', 'cars.create', 'work-orders.index', 'office.staff.index', 'admin.users.index'] as $route) {
        $this->get(route($route))->assertForbidden();
    }

    // 7. Al cerrar sesión vuelve a ser un invitado
    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
    $this->get(route('rentals.index'))->assertRedirect(route('login'));
});

test('un cliente no ve las reservas de otro cliente', function () {
    $other = User::factory()->create();
    Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $other->id]);

    $this->actingAs($this->customer)
        ->get(route('rentals.index'))
        ->assertOk()
        ->assertViewHas('rentals', fn ($rentals) => $rentals->total() === 0);
});
