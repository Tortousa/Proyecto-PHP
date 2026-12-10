<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Versión compacta de CarResource para listados paginados del catálogo.
class CarSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'tarifa_dia'  => (float) $this->daily_rate,
            'anyo'        => $this->year,
            'km'          => $this->mileage,

            'vehiculo' => [
                'maker'    => $this->maker->name,
                'model'    => $this->model->name,
                'car_type' => $this->carType->name,
            ],

            'branch'           => $this->branch?->name,
            'ubicacion'        => $this->branch?->city?->name,
            'imagen_principal' => $this->primaryImage?->url,
        ];
    }
}
