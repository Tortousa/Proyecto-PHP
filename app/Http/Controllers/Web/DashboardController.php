<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;

// Panel principal del usuario autenticado: catálogo con filtros (Livewire CarSearch)
// y sus favoritos (Livewire FavouritesList).
class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard');
    }
}
