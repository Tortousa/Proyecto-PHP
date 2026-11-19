<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Transforma un User en la representación JSON de la API.
// Incluye estadísticas (total_reservas, total_favoritos) que se calculan con loadCount()
// si están disponibles, o con count() de la relación en caso contrario.
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Preferimos los _count precalculados por loadCount() — evitan una consulta extra
        $totalReservas  = $this->rentals_count ?? $this->rentals()->count();
        $totalFavoritos = $this->favouriteCars_count ?? $this->favouriteCars->count();

        return [
            'id'    => $this->id,
            'name'  => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'rol'   => $this->rol,
            'branch_id' => $this->branch_id,

            'estadisticas' => [
                'total_reservas'  => $totalReservas,
                'total_favoritos' => $totalFavoritos,
            ],

            'created_at' => $this->created_at->toDateString(),
        ];
    }
}
