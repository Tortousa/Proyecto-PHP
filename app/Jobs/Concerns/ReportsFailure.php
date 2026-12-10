<?php

namespace App\Jobs\Concerns;

use App\Mail\JobFailedMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

// Comunicación final de un job en cola que ha agotado sus intentos ($tries).
// Laravel llama a failed() y guarda el job en la tabla failed_jobs (visible en el panel de admin,
// donde se puede reintentar o descartar). Aquí además se deja constancia en el log y se avisa al admin.
// Si el correo también está caído el aviso por email falla, pero sin romper nada: queda el log y el panel.
trait ReportsFailure
{
    // Reintentos y espera entre ellos (segundos) si el servidor de correo falla
    public int $tries = 3;
    public int $backoff = 60;

    public function failed(?Throwable $exception): void
    {
        $job     = class_basename(static::class);
        $message = $exception?->getMessage() ?? 'Unknown error';

        Log::error("Job {$job} failed after {$this->tries} attempts: {$message}", ['context' => $this->failureContext()]);

        $admins = User::where('rol', User::ADMIN)->get();
        if ($admins->isEmpty()) {
            return;
        }

        try {
            Mail::to($admins)->send(new JobFailedMail($job, $message, $this->failureContext()));
        } catch (Throwable $mailError) {
            Log::warning("Could not email the failure of {$job}: {$mailError->getMessage()}");
        }
    }

    // Qué estaba enviando el job (para el aviso y el log); cada job lo describe a su manera
    abstract protected function failureContext(): string;
}
