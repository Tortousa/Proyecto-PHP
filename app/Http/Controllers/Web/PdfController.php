<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\BranchReportRequest;
use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Services\CarImageService;
use App\Services\PdfService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Controlador encargado de generar y descargar los PDFs de la aplicación.
// Delega toda la lógica de generación al PdfService — aquí solo preparamos los datos.
class PdfController extends Controller
{
    public function __construct(private PdfService $pdfService) {}

    // PDF simple: ficha de un coche concreto con todos sus datos.
    // Cualquier visitante puede descargarla desde el detalle del vehículo.
    public function carDetail(Request $request, Car $car)
    {
        abort_unless($car->isVisibleTo($request->user()), 404);

        $car->load(['maker', 'model', 'carType', 'fuelType', 'branch', 'city', 'primaryImage']);

        $imagenBase64 = null;
        if ($car->primaryImage) {
            $path = $car->primaryImage->image_path;
            try {
                $bytes = match (true) {
                    $car->primaryImage->isPlaceholder() => app(CarImageService::class)->genericImage($car),
                    str_starts_with($path, 'http')      => file_get_contents($path),
                    default                             => Storage::disk('public')->get($path) ?? Storage::get($path),
                };
                if ($bytes) {
                    $imagenBase64 = 'data:image/jpeg;base64,' . base64_encode($bytes);
                }
            } catch (\Throwable) {}
        }

        $logoBase64 = null;
        $logoPath = public_path('images/logo.png');
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $nombre = "{$car->maker->name}_{$car->model->name}_{$car->year}.pdf";

        return $this->pdfService->download('pdfs.car-detail', compact('car', 'imagenBase64', 'logoBase64'), $nombre);
    }

    // PDF complejo: informe de la flota publicada en el catálogo.
    // Solo accesible para administradores — incluye estadísticas y listado completo.
    public function carsReport(Request $request)
    {
        $this->authorize('viewAny', Car::class);

        // Cargamos todos los coches publicados con sus relaciones para el listado
        $cars = Car::with(['maker', 'model', 'fuelType', 'branch'])
            ->whereNotNull('published_at')
            ->get();

        // Calculamos las estadísticas que aparecerán en el resumen del informe
        $totalCoches  = $cars->count();
        $precioMedio  = $cars->avg('daily_rate') ?? 0;
        $precioMin    = $cars->min('daily_rate') ?? 0;
        $precioMax    = $cars->max('daily_rate') ?? 0;

        // Agrupamos por marca para la tabla de marcas más publicadas
        $porMarca = Car::whereNotNull('published_at')
            ->join('makers', 'cars.maker_id', '=', 'makers.id')
            ->selectRaw('makers.name as maker, COUNT(*) as total, AVG(daily_rate) as precio_medio')
            ->groupBy('makers.name')
            ->orderByDesc('total')
            ->get();

        $datos = compact('cars', 'totalCoches', 'precioMedio', 'precioMin', 'precioMax', 'porMarca');

        return $this->pdfService->download('pdfs.cars-report', $datos, Str::slug(__('Fleet report')) . '.pdf'); // fleet-report.pdf / informe-de-flota.pdf
    }

    // PDF complejo: contrato de alquiler (partes, vehículo, condiciones, extras del pivote, firmas).
    // Lo descargan el cliente de la reserva y el personal que la gestiona (RentalPolicy::view).
    public function contract(Rental $rental)
    {
        abort_unless($rental->contract_number, 404);
        $this->authorize('view', $rental);

        return $this->pdfService->downloadResponse($this->pdfService->contract($rental), $rental->contract_number . '.pdf');
    }

    // PDF complejo: factura de una reserva terminada (la misma que llega adjunta por email)
    public function invoice(Rental $rental)
    {
        abort_unless($rental->invoice, 404);
        $this->authorize('view', $rental);

        return $this->pdfService->downloadResponse($this->pdfService->invoice($rental->invoice), $rental->invoice->number . '.pdf');
    }

    // PDF complejo: informe de actividad de una sucursal (o de todas) en un periodo.
    // Mismas cifras que el panel de informes (ReportService). Permisos en BranchPolicy::viewReports.
    public function branchReport(BranchReportRequest $request, ReportService $reports)
    {
        $data = $request->validated();

        $branch = isset($data['branch']) ? Branch::find($data['branch']) : null;
        $this->authorize('viewReports', [Branch::class, $branch]);

        $report = $reports->branchActivity($branch, Carbon::parse($data['from']), Carbon::parse($data['to']));
        // branch-report-VLC01-2026-12-01_2026-12-31.pdf (en español: informe-de-sucursal-…, «todas» si es global)
        $name   = Str::slug(__('Branch report')) . '-' . ($branch->code ?? Str::slug(__('all'))) . '-' . $data['from'] . '_' . $data['to'] . '.pdf';

        return $this->pdfService->download('pdfs.branch-report', ['report' => $report, 'logoBase64' => $this->pdfService->logo()], $name);
    }
}
