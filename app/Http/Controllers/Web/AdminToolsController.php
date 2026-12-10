<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Herramientas del panel de administración:
// - ejecutar al momento los comandos que corren programados (routes/console.php);
// - revisar los envíos en cola que han fallado (tabla failed_jobs) y reintentarlos o descartarlos.
// Solo se lanzan comandos de esta lista; nunca un nombre que venga de la petición.
// Artisan::call devuelve el código de salida: si no es 0 se informa del fallo en vez de decir "hecho".
class AdminToolsController extends Controller
{
    public const TOOLS = [
        'stats'     => ['command' => 'app:cars-stats',             'label' => 'Send statistics report'],
        'expire'    => ['command' => 'app:expire-rental-requests', 'label' => 'Expire overdue requests'],
        'reminders' => ['command' => 'app:send-rental-reminders',  'label' => "Send tomorrow's reminders"],
    ];

    public function run(string $tool): RedirectResponse
    {
        abort_unless(isset(self::TOOLS[$tool]), 404);

        return $this->call(self::TOOLS[$tool]['command'], [], self::TOOLS[$tool]['label']);
    }

    // Vuelve a poner en la cola un envío fallido (queue:retry)
    public function retryFailed(string $uuid): RedirectResponse
    {
        $this->ensureFailedJobExists($uuid);

        return $this->call('queue:retry', ['id' => [$uuid]], 'Retry delivery');
    }

    // Descarta definitivamente un envío fallido (queue:forget)
    public function forgetFailed(string $uuid): RedirectResponse
    {
        $this->ensureFailedJobExists($uuid);

        return $this->call('queue:forget', ['id' => $uuid], 'Discard delivery');
    }

    // Últimos envíos fallidos para el panel: qué job, qué error y cuándo
    public static function recentFailures(int $limit = 20): Collection
    {
        return DB::table('failed_jobs')->latest('failed_at')->limit($limit)->get()
            ->map(fn ($row) => (object) [
                'uuid'      => $row->uuid,
                'job'       => class_basename(json_decode($row->payload, true)['displayName'] ?? 'Job'),
                'error'     => Str::limit(strtok($row->exception, "\n"), 160),
                'failed_at' => \Illuminate\Support\Carbon::parse($row->failed_at),
            ]);
    }

    private function call(string $command, array $arguments, string $label): RedirectResponse
    {
        $exitCode = Artisan::call($command, $arguments);
        $output   = trim(Artisan::output());

        return $exitCode === 0
            ? back()->with('success', __(':label: done.', ['label' => __($label)]))->with('tool_output', $output)
            : back()->with('error', __(':label: failed (code :code).', ['label' => __($label), 'code' => $exitCode]))->with('tool_output', $output);
    }

    private function ensureFailedJobExists(string $uuid): void
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
    }
}
