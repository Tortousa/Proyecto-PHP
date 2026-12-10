<?php

// Automatización del ciclo de la reserva: evento → listener → job en cola → email.

use App\Events\RentalDecided;
use App\Events\RentalRequested;
use App\Events\RentalReturned;
use App\Events\UserRegistered;
use App\Jobs\SendInvoiceEmailJob;
use App\Jobs\SendRentalDecisionEmailJob;
use App\Jobs\SendRentalRequestedEmailJob;
use App\Listeners\NotifyBranchOfRentalRequest;
use App\Listeners\NotifyCustomerOfRentalDecision;
use App\Listeners\SendInvoiceToCustomer;
use App\Mail\InvoiceMail;
use App\Mail\RentalDecisionMail;
use App\Mail\RentalRequestedMail;
use App\Mail\WelcomeMail;
use App\Models\Branch;
use App\Models\Car;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\User;
use App\Services\RentalService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->branch   = Branch::factory()->create();
    $this->customer = User::factory()->create();
    $this->manager  = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $this->agent    = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $this->mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $this->car      = Car::factory()->published()->create(['branch_id' => $this->branch->id, 'daily_rate' => 50]);
    $this->service  = app(RentalService::class);
});

// ── Eventos y listeners ───────────────────────────────────────────────────────

test('cada evento de la reserva tiene su listener, registrado una sola vez', function (string $event, string $listener) {
    expect(Event::hasListeners($event))->toBeTrue();
    Event::fake();
    Event::assertListening($event, $listener);

    $count = collect(app('events')->getRawListeners()[$event] ?? [])->count();
    expect($count)->toBeLessThanOrEqual(1);
})->with([
    [RentalRequested::class, NotifyBranchOfRentalRequest::class],
    [RentalDecided::class,   NotifyCustomerOfRentalDecision::class],
    [RentalReturned::class,  SendInvoiceToCustomer::class],
]);

test('el servicio lanza un evento en cada paso del ciclo', function () {
    Event::fake([RentalRequested::class, RentalDecided::class, RentalReturned::class]);

    $rental = $this->service->request($this->customer, $this->car, now()->addDay()->toDateString(), now()->addDays(2)->toDateString());
    Event::assertDispatched(RentalRequested::class, fn ($e) => $e->rental->is($rental));

    $this->service->decide($rental, $this->agent, 'confirmed');
    Event::assertDispatched(RentalDecided::class);

    $this->service->handover($rental, $this->agent, ['customer_signature' => 'a', 'staff_signature' => 'b', 'start_mileage' => 100]);
    $this->service->returnVehicle($rental, $this->agent, ['customer_signature' => 'a', 'staff_signature' => 'b', 'end_mileage' => 250]);
    Event::assertDispatched(RentalReturned::class, fn ($e) => $e->rental->invoice !== null);
});

test('si la reserva falla no se lanza ningún evento', function () {
    Event::fake([RentalRequested::class]);
    $this->car->update(['published_at' => null]);

    expect(fn () => $this->service->request($this->customer, $this->car, now()->addDay()->toDateString(), now()->addDays(2)->toDateString()))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    Event::assertNotDispatched(RentalRequested::class);
});

// ── Colas ─────────────────────────────────────────────────────────────────────

test('los avisos de la reserva van a la cola', function () {
    expect(new SendRentalRequestedEmailJob(new Rental))->toBeInstanceOf(ShouldQueue::class)
        ->and(new SendRentalDecisionEmailJob(new Rental))->toBeInstanceOf(ShouldQueue::class)
        ->and(new SendInvoiceEmailJob(new Invoice))->toBeInstanceOf(ShouldQueue::class);

    Queue::fake();

    $rental = $this->service->request($this->customer, $this->car, now()->addDay()->toDateString(), now()->addDays(2)->toDateString());
    Queue::assertPushed(SendRentalRequestedEmailJob::class, fn ($job) => $job->rental->is($rental));

    $this->service->decide($rental, $this->agent, 'rejected');
    Queue::assertPushed(SendRentalDecisionEmailJob::class);
});

// ── Emails ────────────────────────────────────────────────────────────────────

test('la solicitud avisa al gerente y a los agentes de la sucursal, no al mecánico', function () {
    Mail::fake();

    $this->service->request($this->customer, $this->car, now()->addDay()->toDateString(), now()->addDays(2)->toDateString());

    Mail::assertSent(RentalRequestedMail::class, fn ($mail) => $mail->hasTo($this->manager->email)
        && $mail->hasTo($this->agent->email)
        && !$mail->hasTo($this->mechanic->email));
});

test('el cliente recibe la confirmación o el rechazo', function (string $status, string $subject) {
    Mail::fake();
    $rental = Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $this->customer->id]);

    $this->service->decide($rental, $this->agent, $status);

    Mail::assertSent(RentalDecisionMail::class, function ($mail) use ($subject) {
        return $mail->hasTo($this->customer->email) && str_contains($mail->envelope()->subject, $subject);
    });
})->with([
    'confirmada' => ['confirmed', 'Tu reserva está confirmada'],
    'rechazada'  => ['rejected', 'no se ha podido confirmar'],
]);

test('al devolver el coche el cliente recibe la factura con el PDF adjunto', function () {
    Mail::fake();
    $rental = Rental::factory()->status('active')->create([
        'car_id' => $this->car->id, 'customer_id' => $this->customer->id, 'start_mileage' => 100,
    ]);

    $this->service->returnVehicle($rental, $this->agent, ['customer_signature' => 'a', 'staff_signature' => 'b', 'end_mileage' => 300]);

    $invoice = $rental->fresh()->invoice;
    Mail::assertSent(InvoiceMail::class, function (InvoiceMail $mail) use ($invoice) {
        $attachment = $mail->attachments()[0];

        return $mail->hasTo($this->customer->email)
            && $mail->invoice->is($invoice)
            && $attachment->as === $invoice->number . '.pdf';
    });
});

test('los emails se pintan con los datos de la reserva', function () {
    $rental = Rental::factory()->status('confirmed')->create(['car_id' => $this->car->id, 'customer_id' => $this->customer->id]);

    (new RentalRequestedMail($rental))->assertSeeInHtml($this->customer->name)->assertSeeInHtml($this->car->plate);
    (new RentalDecisionMail($rental))->assertSeeInHtml('Tu reserva está confirmada')->assertSeeInHtml($this->branch->name);

    $rental->update(['status' => 'completed']);
    $invoice = Invoice::issueFor($rental->fresh());
    (new InvoiceMail($invoice))->assertSeeInHtml($invoice->number);
});

test('el PDF de la factura se genera con el desglose', function () {
    $rental = Rental::factory()->status('completed')->create(['car_id' => $this->car->id, 'customer_id' => $this->customer->id]);
    $invoice = Invoice::issueFor($rental);

    $html = view('pdfs.invoice', ['invoice' => $invoice, 'rental' => $rental, 'logoBase64' => null])->render();
    expect($html)->toContain($invoice->number)->toContain('Base imponible')->toContain(e($this->customer->name)); // e(): sale escapado (apóstrofos)

    $pdf = app(\App\Services\PdfService::class)->invoice($invoice);
    expect(substr($pdf, 0, 4))->toBe('%PDF');
});

// ── Listeners duplicados (antes cada evento se atendía dos veces) ──────────────

test('al registrarse el email de bienvenida se envía una sola vez', function () {
    Mail::fake();

    UserRegistered::dispatch($this->customer);

    Mail::assertSent(WelcomeMail::class, 1);
});
