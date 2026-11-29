<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

// Herramientas del panel de administración: ejecutan desde la web los mismos comandos
// que corren programados (routes/console.php), por si el admin los necesita al momento.
// Solo se pueden lanzar los comandos de esta lista; nunca un nombre que venga de la petición.
class AdminToolsController extends Controller
{
    public const TOOLS = [
        'stats'     => ['command' => 'app:cars-stats',               'label' => 'Enviar informe de estadísticas'],
        'expire'    => ['command' => 'app:expire-rental-requests',   'label' => 'Caducar solicitudes vencidas'],
        'reminders' => ['command' => 'app:send-rental-reminders',    'label' => 'Enviar recordatorios de mañana'],
    ];

    public function run(string $tool): RedirectResponse
    {
        abort_unless(isset(self::TOOLS[$tool]), 404);

        Artisan::call(self::TOOLS[$tool]['command']);

        return back()
            ->with('success', self::TOOLS[$tool]['label'] . ': hecho.')
            ->with('tool_output', trim(Artisan::output()));
    }
}
