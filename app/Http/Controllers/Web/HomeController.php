<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Car;
use App\Models\CarType;
use App\Services\CarPhotoFetcher;

// Página de inicio pública — visible sin necesidad de estar registrado.
// La búsqueda y el listado de coches los gestiona el componente Livewire CarSearch;
// el controlador solo calcula las cifras reales de la franja amarilla.
class HomeController extends Controller
{
    public function index()
    {
        $stats = [
            'cars'     => Car::published()->count(),
            'branches' => Branch::active()->count(),
            'types'    => CarType::has('cars')->count(),
            'cities'   => Branch::active()->distinct()->count('city_id'),
        ];

        return view('home', compact('stats'));
    }

    // Autor y licencia de las fotos genéricas (Wikimedia Commons obliga a citarlos)
    public function photoCredits(CarPhotoFetcher $photos)
    {
        return view('photo-credits', ['credits' => $photos->credits()]);
    }
}
