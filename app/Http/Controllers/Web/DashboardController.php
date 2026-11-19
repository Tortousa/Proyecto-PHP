<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Car;
use Illuminate\Http\Request;

// Panel principal del usuario autenticado.
// Muestra el catálogo de vehículos disponibles con filtros (marca, combustible, tarifa).
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = Car::published();

        // Filtros opcionales: el usuario puede acotar la búsqueda desde el formulario
        if ($request->filled('maker')) {
            $query->byMaker($request->maker);
        }

        if ($request->filled('min_price') && $request->filled('max_price')) {
            $query->priceBetween($request->min_price, $request->max_price);
        }

        if ($request->filled('fuel_type')) {
            $query->ofFuelType($request->fuel_type);
        }

        // Cargamos las relaciones necesarias para la vista de una sola vez (eager loading)
        $featuredCars = $query
            ->with(['maker', 'model', 'primaryImage', 'city', 'branch'])
            ->latest()
            ->paginate(6);

        return view('dashboard', compact('featuredCars'));
    }
}
