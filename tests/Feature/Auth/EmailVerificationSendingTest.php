<?php

// Envío del email de verificación al registrarse (web y API) y cuentas anteriores a la verificación.

use App\Events\UserRegistered;
use App\Listeners\SendEmailVerification;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Mail::fake(); // el email de bienvenida no interesa aquí
    Notification::fake();
});

$payload = fn (array $overrides = []) => array_merge([
    'name'                  => 'Ana Pérez',
    'email'                 => 'ana@example.com',
    'phone'                 => '600123123',
    'password'              => 'password-segura-123',
    'password_confirmation' => 'password-segura-123',
], $overrides);

test('el registro web envía el email de verificación y deja la cuenta sin verificar', function () use ($payload) {
    $this->post(route('register'), $payload())->assertRedirect(route('dashboard'));

    $user = User::where('email', 'ana@example.com')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);

    // Recién registrado, la zona privada le manda a verificar
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk();
});

test('el registro por la API también envía el email de verificación', function () use ($payload) {
    $this->postJson('/api/auth/register', $payload(['email' => 'api@example.com']))->assertCreated();

    Notification::assertSentTo(User::where('email', 'api@example.com')->firstOrFail(), VerifyEmail::class);
});

test('el evento UserRegistered tiene asociado el listener de verificación', function () {
    Event::fake();
    Event::assertListening(UserRegistered::class, SendEmailVerification::class);
});

test('a un usuario ya verificado no se le vuelve a enviar', function () {
    $user = User::factory()->create();

    (new SendEmailVerification)->handle(new UserRegistered($user));

    Notification::assertNothingSent();
});

test('el usuario puede pedir otro enlace desde la pantalla de verificación', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('la migración da por verificadas las cuentas creadas antes de activar la verificación', function () {
    $old = User::factory()->unverified()->create();
    $verifiedAt = now()->subYear()->startOfSecond();
    $verified = User::factory()->create(['email_verified_at' => $verifiedAt]);

    $migration = require database_path('migrations/2026_11_29_000003_mark_existing_users_as_verified.php');
    $migration->up();

    expect($old->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($verified->fresh()->email_verified_at->equalTo($verifiedAt))->toBeTrue();
});
