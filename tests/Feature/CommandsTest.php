<?php

// Comandos de Artisan, su programación y su ejecución desde el panel de administración.

use App\Jobs\SendInvoiceEmailJob;
use App\Mail\RentalReminderMail;
use App\Mail\StatsReportMail;
use App\Models\Branch;
use App\Models\Car;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Event::fake();
    $this->branch = Branch::factory()->create(['code' => 'VLC01']);
    $this->car    = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
});

// ── app:expire-rental-requests ────────────────────────────────────────────────

test('caduca las solicitudes sin confirmar cuya recogida ya ha llegado', function () {
    $stale   = Rental::factory()->between(now()->toDateString(), now()->addDays(2)->toDateString())->create(['car_id' => $this->car->id]);
    $future  = Rental::factory()->between(now()->addDays(5)->toDateString(), now()->addDays(6)->toDateString())->create(['car_id' => $this->car->id]);
    $handled = Rental::factory()->status('confirmed')->between(now()->subDay()->toDateString(), now()->addDay()->toDateString())->create(['car_id' => Car::factory()->create()->id]);

    $this->artisan('app:expire-rental-requests --dry-run')->expectsOutputToContain('1 solicitudes caducarían')->assertSuccessful();
    expect($stale->fresh()->status)->toBe('requested');

    $this->artisan('app:expire-rental-requests')->expectsOutputToContain('1 solicitudes canceladas')->assertSuccessful();
    expect($stale->fresh()->status)->toBe('cancelled')
        ->and($future->fresh()->status)->toBe('requested')
        ->and($handled->fresh()->status)->toBe('confirmed');

    $this->artisan('app:expire-rental-requests')->expectsOutput('No hay solicitudes caducadas.');
});

// ── app:send-rental-reminders ─────────────────────────────────────────────────

test('encola un recordatorio para cada cliente que recoge mañana', function () {
    Mail::fake();
    $tomorrow = now()->addDay()->toDateString();
    $confirmed = Rental::factory()->status('confirmed')->between($tomorrow, now()->addDays(3)->toDateString())->create(['car_id' => $this->car->id]);
    Rental::factory()->between($tomorrow, now()->addDays(3)->toDateString())->create(['car_id' => Car::factory()->create()->id]); // sin confirmar

    $this->artisan('app:send-rental-reminders')->expectsOutputToContain(': 1.')->assertSuccessful();

    Mail::assertQueued(RentalReminderMail::class, fn ($mail) => $mail->hasTo($confirmed->customer->email));
    Mail::assertQueuedCount(1);
});

// ── app:overdue-returns y app:overdue-work-orders ─────────────────────────────

test('lista las devoluciones vencidas', function () {
    Rental::factory()->status('active')->between(now()->subDays(5)->toDateString(), now()->subDays(2)->toDateString())->create(['car_id' => $this->car->id]);

    $this->artisan('app:overdue-returns')->expectsOutputToContain('1 devoluciones vencidas')->assertSuccessful();
    $this->artisan('app:overdue-returns --branch=MAD99')->expectsOutput('No hay devoluciones vencidas.');
});

test('lista las órdenes de taller retrasadas', function () {
    WorkOrder::factory()->create(['car_id' => $this->car->id, 'start_date' => now()->subDays(5), 'end_date' => now()->subDay()]);
    WorkOrder::factory()->completed()->create(['car_id' => $this->car->id, 'start_date' => now()->subDays(5), 'end_date' => now()->subDay()]);

    $this->artisan('app:overdue-work-orders')->expectsOutputToContain('1 órdenes retrasadas')->assertSuccessful();
});

// ── app:resend-invoice ────────────────────────────────────────────────────────

test('reenvía una factura existente y avisa si no existe', function () {
    Queue::fake();
    $invoice = Invoice::issueFor(Rental::factory()->status('completed')->create(['car_id' => $this->car->id]));

    $this->artisan('app:resend-invoice', ['number' => $invoice->number])->assertSuccessful();
    Queue::assertPushed(SendInvoiceEmailJob::class, fn ($job) => $job->invoice->is($invoice));

    $this->artisan('app:resend-invoice', ['number' => 'FAC-0000-000000'])->assertFailed();
});

// ── app:fleet-availability ────────────────────────────────────────────────────

test('muestra la disponibilidad de la flota por sucursal', function () {
    Car::factory()->published()->create(['branch_id' => $this->branch->id]);
    Rental::factory()->between('2027-09-10', '2027-09-12')->create(['car_id' => $this->car->id]);

    $this->artisan('app:fleet-availability 2027-09-11 2027-09-11')
        ->expectsTable(['Código', 'Sucursal', 'En catálogo', 'Libres', 'Ocupados'], [['VLC01', $this->branch->name, 2, 1, 1]])
        ->assertSuccessful();

    $this->artisan('app:fleet-availability 2027-09-11 2027-09-01')->assertExitCode(2);
});

// ── Programación y ejecución desde código ─────────────────────────────────────

test('las tareas diarias están programadas', function () {
    $commands = collect(app(Schedule::class)->events())->map->command->implode(' ');

    expect($commands)->toContain('app:expire-rental-requests')
        ->toContain('app:cars-stats')
        ->toContain('app:send-rental-reminders')
        ->not->toContain('clean-old-drafts');
});

test('el admin lanza las tareas desde el panel (Artisan::call)', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $stale = Rental::factory()->between(now()->toDateString(), now()->addDay()->toDateString())->create(['car_id' => $this->car->id]);

    $this->actingAs($admin)->get(route('admin.users.index'))->assertSee(route('admin.tools.run', 'expire'));

    $this->actingAs($admin)->from(route('admin.users.index'))
        ->post(route('admin.tools.run', 'expire'))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('tool_output', fn ($out) => str_contains($out, '1 solicitudes canceladas'));
    expect($stale->fresh()->status)->toBe('cancelled');

    $this->actingAs($admin)->post(route('admin.tools.run', 'stats'))->assertRedirect();
    Mail::assertSent(StatsReportMail::class);

    $this->actingAs($admin)->post(route('admin.tools.run', 'reminders'))->assertSessionHas('success');

    // Solo los comandos de la lista
    $this->actingAs($admin)->post('/admin/tools/migrate:fresh')->assertNotFound();
});

test('las tareas del panel solo las lanza el admin', function () {
    $this->actingAs(User::factory()->manager()->create(['branch_id' => $this->branch->id]))
        ->post(route('admin.tools.run', 'expire'))
        ->assertForbidden();
});
