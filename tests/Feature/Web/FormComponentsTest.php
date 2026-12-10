<?php

// Componentes de formulario reutilizables (x-form-*) y vistas que los usan.

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

// ── COMPONENTES ────────────────────────────────────────────────────────────────

test('x-form-label marca los campos obligatorios', function () {
    $html = (string) $this->blade('<x-form-label for="email" value="Email" :required="true" />');

    expect($html)->toContain('for="email"')->toContain('Email')->toContain('text-red-500');
});

test('x-form-input pinta etiqueta, valor e id propio', function () {
    $this->blade('<x-form-input name="name" id="name_7" label="Nombre" value="Ana" :required="true" />')
        ->assertSee('for="name_7"', false)
        ->assertSee('id="name_7"', false)
        ->assertSee('value="Ana"', false)
        ->assertSee('required', false);
});

test('x-form-input nunca rellena una contraseña', function () {
    $this->blade('<x-form-input name="password" type="password" label="Contraseña" value="secreta" />')
        ->assertDontSee('secreta');
});

test('x-form-input muestra el error de su bolsa y no el de otra', function () {
    $errors = (new ViewErrorBag)->put('updatePassword', new MessageBag(['password' => 'Error de la bolsa']));
    view()->share('errors', $errors);

    expect((string) $this->blade('<x-form-input name="password" type="password" bag="updatePassword" />'))
        ->toContain('Error de la bolsa')->toContain('border-red-500');

    expect((string) $this->blade('<x-form-input name="password" type="password" />'))
        ->not->toContain('Error de la bolsa');
});

test('x-form-select acepta modelos o un array valor => texto', function () {
    Event::fake();
    $branches = Branch::factory()->count(2)->create();

    // Devuelve el valor de la opción marcada como selected
    $selectedValue = fn (string $html) => preg_match('/<option\s+value="([^"]*)"[^>]*\bselected\b/', $html, $m) ? $m[1] : null;

    $html = (string) $this->blade('<x-form-select name="branch_id" label="Sucursal" :options="$branches" :selected="$selected" />', [
        'branches' => $branches, 'selected' => $branches[1]->id,
    ]);
    // e(): el nombre sale escapado en el HTML (una ciudad aleatoria puede llevar apóstrofo)
    expect($html)->toContain(e($branches[0]->name))->toContain(__('Select an option'))
        ->and($selectedValue($html))->toBe((string) $branches[1]->id);

    $html = (string) $this->blade('<x-form-select name="rol" :options="$roles" selected="agente_entrega" :placeholder="false" />', [
        'roles' => ['user' => 'Cliente', 'agente_entrega' => 'Agente'],
    ]);
    expect($html)->toContain('Agente')->not->toContain(__('Select an option'))
        ->and($selectedValue($html))->toBe('agente_entrega');
});

test('x-form-date no se rompe con una fecha no válida: la muestra tal cual', function () {
    $this->blade('<x-form-date name="from" label="Desde" selected="no-es-fecha" />')
        ->assertSee('value="no-es-fecha"', false);
});

test('x-form-date formatea la fecha y x-form-checkbox respeta checked', function () {
    $this->blade('<x-form-date name="start_date" label="Inicio" :selected="$d" />', ['d' => now()->setDate(2026, 12, 24)])
        ->assertSee('value="2026-12-24"', false);

    $this->blade('<x-form-checkbox name="remember" label="Recordarme" :checked="true" />')
        ->assertSee('checked', false)
        ->assertSee('Recordarme');
});

// ── VISTAS QUE USAN LOS COMPONENTES ────────────────────────────────────────────

beforeEach(function () {
    Event::fake();
    $this->branch = Branch::factory()->create();
    $this->car    = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
});

test('los formularios de entrega y devolución piden la firma del cliente una sola vez', function () {
    $agent = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $handover = Rental::factory()->status('confirmed')->create(['car_id' => $this->car->id]);
    $return   = Rental::factory()->status('active')->create([
        'car_id' => Car::factory()->published()->create(['branch_id' => $this->branch->id])->id,
        'start_mileage' => 1000,
    ]);

    $html = $this->actingAs($agent)->get(route('rentals.index'))->assertOk()->getContent();

    // Antes: la entrega repetía customer_signature y la devolución no lo tenía (siempre fallaba)
    expect(substr_count($html, 'id="handover_customer_' . $handover->id . '"'))->toBe(1)
        ->and(substr_count($html, 'id="return_customer_' . $return->id . '"'))->toBe(1)
        ->and($html)->toContain('id="return_km_' . $return->id . '"');
});

test('las vistas de taller, personal, edición de usuario y auth se pintan con los componentes', function () {
    $manager = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $agent   = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    WorkOrder::factory()->create(['car_id' => $this->car->id]);

    $this->actingAs($manager)->get(route('work-orders.index'))->assertOk()
        ->assertSee('name="car_id"', false)->assertSee('name="cost"', false);

    $this->actingAs($manager)->get(route('office.staff.index'))->assertOk()
        ->assertSee('id="rol_' . $agent->id . '"', false);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.edit', $agent))->assertOk()
        ->assertSee('name="branch_id"', false)->assertSee($this->branch->name);

    $this->actingAs($manager)->get(route('profile.edit'))->assertOk()
        ->assertSee('id="update_password_current_password"', false)
        ->assertSee('id="delete_password"', false);

    auth()->logout();
    $this->get(route('login'))->assertOk()->assertSee('id="remember_me"', false);
    $this->get(route('register'))->assertOk()->assertSee('name="password_confirmation"', false);
});
