<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'code'      => $this->code,
            'name'      => $this->name,
            'city'      => $this->whenLoaded('city', fn () => $this->city->name),
            'address'   => $this->address,
            'phone'     => $this->phone,
            'email'     => $this->email,
            'opens_at'  => substr((string) $this->opens_at, 0, 5),
            'closes_at' => substr((string) $this->closes_at, 0, 5),
            'is_active' => $this->is_active,
        ];
    }
}
