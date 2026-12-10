<?php

// Cola real (driver database + queue:work), fallos de transporte, reintentos y recuperación.
// A diferencia de RentalAutomationTest (que simula la cola con fakes), aquí los jobs se guardan
// en la tabla jobs y los procesa el worker de verdad, como en producción.

use App\Jobs\SendCarPublishedEmailJob;
use App\Jobs\SendRentalRequestedEmailJob;
use App\Mail\CarPublishedMail;
use App\Mail\JobFailedMail;
use App\Models\Branch;
use App\Models\Car;
use App\Models\User;
use App\Services\RentalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

beforeEach(function () {
    config(['queue.default' => 'database']);
    useMailer('array');

    $this->branch      = Branch::factory()->create();
    $this->otherBranch = Branch::factory()->create();

    $this->admin       = User::factory()->admin()->create();
    $this->customer    = User::factory()->create();
    $this->manager     = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $this->agent       = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $this->mechanic    = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $this->remoteAgent = User::factory()->agent()->create(['branch_id' => $this->otherBranch->id]);
    $this->remoteBoss  = User::factory()->manager()->create(['branch_id' => $this->otherBranch->id]);

    $this->car = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
});

// Cambia el transporte de correo: 'array' (guarda los emails en memoria) o 'failing' (servidor caído)
function useMailer(string $name): void
{
    Mail::extend('failing', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Servidor de correo caído (simulado)');
        }

        public function __toString(): string
        {
            return 'failing://';
        }
    });

    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => $name]);
    app('mail.manager')->forgetMailers();
}

// Emails "enviados" por el transporte array
function sentEmails(): \Illuminate\Support\Collection
{
    return collect(app('mail.manager')->mailer('array')->getSymfonyTransport()->messages());
}

function recipientsOf($sentMessage): array
{
    return collect($sentMessage->getOriginalMessage()->getTo())->map->getAddress()->all();
}

function work(): void
{
    test()->artisan('queue:work', ['--once' => true, '--stop-when-empty' => true])->assertSuccessful();
}

function requestRental(): void
{
    app(RentalService::class)->request(test()->customer, test()->car, now()->addDays(3)->toDateString(), now()->addDays(4)->toDateString());
}

// ── Flujo completo con worker ─────────────────────────────────────────────────

test('la solicitud queda en la cola y el worker envía el aviso a la sucursal correcta', function () {
    requestRental();

    // Antes del worker: 1 job pendiente y ningún correo
    expect(DB::table('jobs')->count())->toBe(1)
        ->and(json_decode(DB::table('jobs')->value('payload'), true)['displayName'])->toBe(SendRentalRequestedEmailJob::class)
        ->and(sentEmails())->toHaveCount(0);

    work();

    // Después: cola vacía, sin fallos y 1 correo
    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0)
        ->and(sentEmails())->toHaveCount(1);

    $email = sentEmails()->first();
    expect($email->getOriginalMessage()->getSubject())->toStartWith('Nueva solicitud de reserva')
        ->and(recipientsOf($email))->toContain($this->manager->email, $this->agent->email)
        ->and(recipientsOf($email))->not->toContain($this->mechanic->email)
        ->and(recipientsOf($email))->not->toContain($this->remoteAgent->email)
        ->and(recipientsOf($email))->not->toContain($this->remoteBoss->email);
});

// ── Fallo de transporte: reintentos, fallido, aviso y recuperación ────────────

test('si el correo falla el job se reintenta, queda fallido y se recupera desde el panel', function () {
    useMailer('failing');
    requestRental();

    // Intento 1: falla y vuelve a la cola con espera (backoff)
    work();
    $job = DB::table('jobs')->first();
    expect($job->attempts)->toBe(1)
        ->and(DB::table('failed_jobs')->count())->toBe(0);

    // Mientras no pasa el backoff, el worker no lo vuelve a coger
    work();
    expect(DB::table('jobs')->value('attempts'))->toBe(1);

    // Intentos 2 y 3: al agotar los reintentos pasa a failed_jobs
    $this->travel(61)->seconds();
    work();
    $this->travel(61)->seconds();
    work();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(1);
    $failed = DB::table('failed_jobs')->first();
    expect($failed->exception)->toContain('Servidor de correo caído');

    // El admin lo ve en el panel con su error
    $this->actingAs($this->admin)->get(route('admin.users.index'))
        ->assertSee('Envíos fallidos')
        ->assertSee('SendRentalRequestedEmailJob')
        ->assertSee('Servidor de correo caído');

    // El correo vuelve a funcionar: se reintenta desde el panel y el worker lo envía
    useMailer('array');
    $this->actingAs($this->admin)
        ->post(route('admin.failed-jobs.retry', $failed->uuid))
        ->assertSessionHas('success');
    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(1);

    work();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(sentEmails())->toHaveCount(1)
        ->and(sentEmails()->first()->getOriginalMessage()->getSubject())->toStartWith('Nueva solicitud de reserva');
});

test('un envío fallido también se puede descartar desde el panel', function () {
    useMailer('failing');
    SendCarPublishedEmailJob::dispatch($this->car);

    foreach (range(1, 3) as $attempt) {
        work();
        $this->travel(61)->seconds();
    }
    $uuid = DB::table('failed_jobs')->value('uuid');

    $this->actingAs($this->admin)->delete(route('admin.failed-jobs.forget', $uuid))->assertSessionHas('success');
    expect(DB::table('failed_jobs')->count())->toBe(0);

    $this->actingAs($this->admin)->post(route('admin.failed-jobs.retry', $uuid))->assertNotFound();
});

// ── Comunicación final (failed) ───────────────────────────────────────────────

test('al fallar definitivamente se avisa al admin por email', function () {
    Mail::fake();

    (new SendRentalRequestedEmailJob(app(RentalService::class)
        ->request($this->customer, $this->car, now()->addDays(3)->toDateString(), now()->addDays(4)->toDateString())))
        ->failed(new RuntimeException('SMTP no responde'));

    Mail::assertSent(JobFailedMail::class, fn ($mail) => $mail->hasTo($this->admin->email)
        && $mail->job === 'SendRentalRequestedEmailJob'
        && str_contains($mail->error, 'SMTP no responde'));
});

test('si el aviso al admin también falla, failed() no rompe nada', function () {
    useMailer('failing');

    expect(fn () => (new SendCarPublishedEmailJob($this->car))->failed(new RuntimeException('SMTP no responde')))
        ->not->toThrow(Throwable::class);
});

// ── Destinatarios del aviso de coche publicado ────────────────────────────────

test('el aviso de coche publicado llega solo a los gerentes de su sucursal', function () {
    SendCarPublishedEmailJob::dispatch($this->car);
    work();

    $email = sentEmails()->first();
    expect(sentEmails())->toHaveCount(1)
        ->and($email->getOriginalMessage()->getSubject())->toStartWith('Nuevo vehículo en el catálogo')
        ->and(recipientsOf($email))->toBe([$this->manager->email]);
});

// ── Herramientas del panel: código de salida ──────────────────────────────────

test('si un comando del panel falla no se muestra "hecho"', function () {
    // Sustituimos el comando por uno que termina con código de salida 1 (error)
    \Illuminate\Support\Facades\Artisan::command('app:expire-rental-requests', fn () => 1);

    $this->actingAs($this->admin)
        ->post(route('admin.tools.run', 'expire'))
        ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'ha fallado'))
        ->assertSessionMissing('success');
});
