<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Detalle completo de un vehículo de la flota.
class CarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'plate'        => $this->plate,
            'year'         => $this->year,
            'mileage'      => $this->mileage,
            'vin'          => $this->vin,
            'description'  => $this->description,
            'published_at' => $this->published_at,

            'tarifa' => [
                'daily_rate' => (float) $this->daily_rate,
                'deposit'    => (float) $this->deposit,
            ],

            'vehiculo' => [
                'maker'     => $this->maker->name,
                'model'     => $this->model->name,
                'car_type'  => $this->carType->name,
                'fuel_type' => $this->fuelType->name,
            ],

            'branch'           => new BranchResource($this->whenLoaded('branch')),
            'equipamiento'     => $this->whenLoaded('features', fn () => $this->features->pluck('name')),
            'imagen_principal' => $this->primaryImage?->url,
            'imagenes'         => CarImageResource::collection($this->whenLoaded('images')),

            'created_at' => $this->created_at->toDateString(),
        ];
    }
}
