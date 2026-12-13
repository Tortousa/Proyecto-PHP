<?php

// Informes (sprint 6, primera fase): ReportService, panel Livewire ReportsPanel,
// informe de sucursal en PDF, y contrato y factura de una reserva en PDF.

use App\Livewire\ReportsPanel;
use App\Models\Branch;
use App\Models\Car;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\ReportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    Event::fake();

    $this->branch = Branch::factory()->create(['code' => 'VLC01']);
    $this->other  = Branch::factory()->create(['code' => 'MAD01']);
    $this->carA   = Car::factory()->published()->create(['branch_id' => $this->branch->id, 'daily_rate' => 50]);
    $this->carB   = Car::factory()->published()->create(['branch_id' => $this->branch->id, 'daily_rate' => 80]);
    $this->remote = Car::factory()->published()->create(['branch_id' => $this->other->id]);

    $this->admin    = User::factory()->admin()->create();
    $this->manager  = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $this->agent    = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $this->customer = User::factory()->create();

    // Periodo del informe: 1 al 10 de marzo de 2027 (10 días)
    $this->from = Carbon::parse('2027-03-01');
    $this->to   = Carbon::parse('2027-03-10');
});

// Reserva de un coche entre dos fechas con un estado
function rentalFor(Car $car, string $start, string $end, string $status = 'completed', array $extra = []): Rental
{
    return Rental::factory()->status($status)->between($start, $end)->create(['car_id' => $car->id] + $extra);
}

// ── ReportService ─────────────────────────────────────────────────────────────

test('las cifras de la sucursal: reservas, ingresos, ocupación, coches y taller', function () {
    $done = rentalFor($this->carA, '2027-03-02', '2027-03-04');        // 3 días, completada
    $this->travelTo('2027-03-05');
    Invoice::issueFor($done->fresh());                                    // factura dentro del periodo
    $this->travelBack();
    rentalFor($this->carA, '2027-03-08', '2027-03-09', 'confirmed');     // 2 días
    rentalFor($this->carB, '2027-03-05', '2027-03-05', 'cancelled');     // no ocupa ni cuenta en la media
    rentalFor($this->carB, '2027-02-27', '2027-03-02', 'completed');     // empieza antes: solo 2 días dentro
    rentalFor($this->remote, '2027-03-03', '2027-03-04');                // otra sucursal: no cuenta
    WorkOrder::factory()->create(['car_id' => $this->carB->id, 'start_date' => '2027-03-06', 'end_date' => '2027-03-07', 'cost' => 120]);

    $report = app(ReportService::class)->branchActivity($this->branch, $this->from, $this->to);

    $byStatus = $report['rentals']['by_status']->pluck('count', 'status');
    expect($report['days'])->toBe(10)
        ->and($report['rentals']['total'])->toBe(3)                      // las que empiezan en el periodo
        ->and($byStatus['completed'])->toBe(1)
        ->and($byStatus['confirmed'])->toBe(1)
        ->and($byStatus['cancelled'])->toBe(1)
        ->and($report['rentals']['avg_days'])->toBe(2.5)                 // (3 + 2) / 2
        ->and($report['revenue']['invoices'])->toBe(1)
        ->and($report['revenue']['total'])->toBe((float) $done->total_price)
        ->and($report['occupancy']['fleet'])->toBe(2)
        ->and($report['occupancy']['capacity'])->toBe(20)
        ->and($report['occupancy']['rented_days'])->toBe(7)              // 3 + 2 + 2 (la que empezó antes)
        ->and($report['occupancy']['percent'])->toBe(35.0)
        ->and($report['top_cars']->first()['car']->id)->toBe($this->carA->id)
        ->and($report['top_cars']->first()['rentals'])->toBe(2)
        ->and($report['workshop']['opened'])->toBe(1)
        ->and($report['workshop']['cost'])->toBe(120.0)
        ->and($report['branches'])->toBeEmpty();
});

test('el informe global suma todas las sucursales y las desglosa', function () {
    rentalFor($this->carA, '2027-03-02', '2027-03-03');
    rentalFor($this->remote, '2027-03-02', '2027-03-03');

    $report = app(ReportService::class)->branchActivity(null, $this->from, $this->to);

    expect($report['rentals']['total'])->toBe(2)
        ->and($report['occupancy']['fleet'])->toBe(3)
        ->and($report['branches']->pluck('rentals', 'branch.code')->all())->toMatchArray(['VLC01' => 1, 'MAD01' => 1]);
});

test('sin datos el informe sale a cero sin dividir por cero', function () {
    $empty = Branch::factory()->create();

    $report = app(ReportService::class)->branchActivity($empty, $this->from, $this->to);

    expect($report['occupancy']['percent'])->toBe(0.0)
        ->and($report['revenue']['avg_ticket'])->toBe(0.0)
        ->and($report['top_cars'])->toBeEmpty();
});

// ── Acceso al panel ───────────────────────────────────────────────────────────

test('admin y gerente ven Informes; agente, mecánico y cliente no', function () {
    $this->actingAs($this->admin)->get(route('reports.index'))->assertOk()->assertSeeLivewire(ReportsPanel::class);
    $this->actingAs($this->manager)->get(route('reports.index'))->assertOk();
    $this->actingAs($this->manager)->get(route('dashboard'))->assertSee('href="' . route('reports.index') . '"', false);

    foreach ([$this->agent, $this->customer, User::factory()->mechanic()->create(['branch_id' => $this->branch->id])] as $user) {
        $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard'))->assertDontSee('href="' . route('reports.index') . '"', false);
    }
});

test('el admin elige sucursal o todas y las cifras cambian al momento', function () {
    rentalFor($this->carA, now()->toDateString(), now()->toDateString(), 'confirmed');
    rentalFor($this->remote, now()->toDateString(), now()->toDateString(), 'confirmed');

    Livewire::actingAs($this->admin)->test(ReportsPanel::class)
        ->assertSet('branchId', null)
        ->assertSee(__('By branch'))
        ->assertViewHas('report', fn ($r) => $r['rentals']['total'] === 2)
        ->set('branchId', $this->other->id)
        ->assertViewHas('report', fn ($r) => $r['rentals']['total'] === 1 && $r['branch']->is($this->other));
});

test('el gerente solo ve su sucursal aunque manipule el filtro', function () {
    Livewire::actingAs($this->manager)->test(ReportsPanel::class)
        ->assertSet('branchId', $this->branch->id)
        ->set('branchId', $this->other->id)
        ->assertSet('branchId', $this->branch->id)
        ->assertViewHas('report', fn ($r) => $r['branch']->is($this->branch))
        ->assertViewHas('branches', fn ($b) => $b->isEmpty());
});

test('las fechas se validan y los accesos rápidos cambian el periodo', function () {
    Livewire::actingAs($this->admin)->test(ReportsPanel::class)
        ->set('from', '2027-03-10')
        ->set('to', '2027-03-01')
        ->assertHasErrors(['to'])
        ->assertViewHas('report', null)
        ->set('from', 'no-es-fecha')
        ->assertHasErrors(['from'])
        ->call('period', 'last_month')
        ->assertSet('from', now()->subMonthNoOverflow()->startOfMonth()->toDateString())
        ->assertSet('to', now()->subMonthNoOverflow()->endOfMonth()->toDateString())
        ->assertHasNoErrors();
});

// ── Informe de sucursal en PDF ────────────────────────────────────────────────

test('el PDF del informe respeta los mismos permisos que el panel', function () {
    $query = ['from' => '2027-03-01', 'to' => '2027-03-10'];

    $this->actingAs($this->manager)->get(route('reports.branch.pdf', $query + ['branch' => $this->branch->id]))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->manager)->get(route('reports.branch.pdf', $query + ['branch' => $this->other->id]))->assertForbidden();
    $this->actingAs($this->manager)->get(route('reports.branch.pdf', $query))->assertForbidden(); // global: solo admin

    $this->actingAs($this->admin)->get(route('reports.branch.pdf', $query))->assertOk();
    $this->actingAs($this->agent)->get(route('reports.branch.pdf', $query + ['branch' => $this->branch->id]))->assertForbidden();
});

test('el PDF del informe valida las fechas sin romperse', function () {
    $this->actingAs($this->admin)
        ->get(route('reports.branch.pdf', ['from' => '2027-03-10', 'to' => '2027-03-01']))
        ->assertSessionHasErrors('to');

    $this->actingAs($this->admin)
        ->get(route('reports.branch.pdf', ['from' => 'basura', 'to' => '2027-03-01']))
        ->assertSessionHasErrors('from');

    $this->actingAs($this->admin)
        ->get(route('reports.branch.pdf', ['from' => '2027-01-01', 'to' => '2028-06-01']))
        ->assertSessionHasErrors('to'); // más de un año
});

test('la plantilla del informe muestra las cifras', function () {
    rentalFor($this->carA, '2027-03-02', '2027-03-04');
    $report = app(ReportService::class)->branchActivity($this->branch, $this->from, $this->to);

    $html = view('pdfs.branch-report', ['report' => $report, 'logoBase64' => null])->render();

    expect($html)->toContain('VLC01')->toContain(__('Rentals by status'))->toContain(e($this->carA->model->name));
});

// ── Contrato y factura en PDF ─────────────────────────────────────────────────

test('el contrato en PDF lo descargan su cliente y el personal de la sucursal', function () {
    $rental = rentalFor($this->carA, '2027-03-02', '2027-03-04', 'active', [
        'customer_id' => $this->customer->id, 'contract_number' => 'ALQ-20270302-000001',
        'customer_signature' => 'Ana', 'staff_signature' => 'Luis', 'start_mileage' => 1000, 'handed_over_at' => now(),
    ]);

    $this->actingAs($this->customer)->get(route('rentals.contract.pdf', $rental))
        ->assertOk()->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'attachment; filename="ALQ-20270302-000001.pdf"');
    $this->actingAs($this->agent)->get(route('rentals.contract.pdf', $rental))->assertOk();

    $this->actingAs(User::factory()->create())->get(route('rentals.contract.pdf', $rental))->assertForbidden();
    $this->actingAs(User::factory()->agent()->create(['branch_id' => $this->other->id]))->get(route('rentals.contract.pdf', $rental))->assertForbidden();
});

test('sin contrato o sin factura el PDF no existe', function () {
    $rental = rentalFor($this->carA, '2027-03-02', '2027-03-04', 'confirmed', ['customer_id' => $this->customer->id]);

    $this->actingAs($this->customer)->get(route('rentals.contract.pdf', $rental))->assertNotFound();
    $this->actingAs($this->customer)->get(route('rentals.invoice.pdf', $rental))->assertNotFound();
});

test('la factura en PDF se descarga desde la lista de reservas', function () {
    $rental  = rentalFor($this->carA, '2027-03-02', '2027-03-04', 'completed', [
        'customer_id' => $this->customer->id, 'contract_number' => 'ALQ-20270302-000002',
    ]);
    $invoice = Invoice::issueFor($rental);

    $this->actingAs($this->customer)->get(route('rentals.index'))
        ->assertSee(route('rentals.invoice.pdf', $rental))
        ->assertSee(route('rentals.contract.pdf', $rental));

    $this->actingAs($this->customer)->get(route('rentals.invoice.pdf', $rental))
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename="' . $invoice->number . '.pdf"');
});

test('la plantilla del contrato incluye partes, condiciones, extras y firmas', function () {
    $rental = rentalFor($this->carA, '2027-03-02', '2027-03-04', 'completed', [
        'customer_id' => $this->customer->id, 'contract_number' => 'ALQ-20270302-000003',
        'customer_signature' => 'Ana Pérez', 'staff_signature' => 'Luis Gómez',
        'start_mileage' => 1000, 'end_mileage' => 1350, 'handed_over_at' => now(), 'returned_at' => now(),
        'return_customer_signature' => 'Ana Pérez', 'return_staff_signature' => 'Luis Gómez',
    ]);
    $extra = \App\Models\Extra::factory()->create(['name' => 'Silla infantil', 'max_quantity' => 2, 'pricing_type' => 'per_day', 'price' => 6]);
    $rental->addExtra($extra, 2);

    $html = view('pdfs.contract', ['rental' => $rental->fresh(['car.maker', 'car.model', 'customer', 'pickupBranch', 'returnBranch', 'extras']), 'logoBase64' => null])->render();

    expect($html)->toContain('ALQ-20270302-000003')
        ->toContain(e($this->customer->name))
        ->toContain('Silla infantil')
        ->toContain('Ana Pérez')
        ->toContain('350 km');
});

test('los PDF se descargan con nombre en inglés y en español según el idioma', function () {
    $query = ['branch' => $this->branch->id, 'from' => '2027-03-01', 'to' => '2027-03-10'];

    $this->actingAs($this->admin)->get(route('reports.branch.pdf', $query))
        ->assertHeader('content-disposition', 'attachment; filename=branch-report-VLC01-2027-03-01_2027-03-10.pdf');
    $this->actingAs($this->admin)->get(route('reports.branch.pdf', ['from' => '2027-03-01', 'to' => '2027-03-10']))
        ->assertHeader('content-disposition', 'attachment; filename=branch-report-all-2027-03-01_2027-03-10.pdf');
    $this->actingAs($this->admin)->get(route('admin.cars.report.pdf'))
        ->assertHeader('content-disposition', 'attachment; filename=fleet-report.pdf');

    $this->get(route('lang.switch', 'es'));
    $this->actingAs($this->admin)->get(route('reports.branch.pdf', $query))
        ->assertHeader('content-disposition', 'attachment; filename=informe-de-sucursal-VLC01-2027-03-01_2027-03-10.pdf');
    $this->actingAs($this->admin)->get(route('admin.cars.report.pdf'))
        ->assertHeader('content-disposition', 'attachment; filename=informe-de-la-flota.pdf');
});

test('el informe PDF valida sus campos con BranchReportRequest', function () {
    $this->actingAs($this->admin)
        ->get(route('reports.branch.pdf', ['branch' => 999999]))
        ->assertSessionHasErrors(['branch', 'from', 'to']);
});
