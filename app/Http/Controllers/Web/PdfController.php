<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Services\CarImageService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Controlador encargado de generar y descargar los PDFs de la aplicación.
// Delega toda la lógica de generación al PdfService — aquí solo preparamos los datos.
class PdfController extends Controller
{
    public function __construct(private PdfService $pdfService) {}

    // PDF simple: ficha de un coche concreto con todos sus datos.
    // Cualquier visitante puede descargarla desde el detalle del vehículo.
    public function carDetail(Car $car)
    {
        $car->load(['maker', 'model', 'carType', 'fuelType', 'branch', 'city', 'primaryImage']);

        $imagenBase64 = null;
        if ($car->primaryImage) {
            $path = $car->primaryImage->image_path;
            try {
                $bytes = match (true) {
                    $car->primaryImage->isPlaceholder() => app(CarImageService::class)->render($car),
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

        return $this->pdfService->download('pdfs.cars-report', $datos, 'informe-flota.pdf');
    }
}
