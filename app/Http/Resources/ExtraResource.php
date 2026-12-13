<?php

namespace App\Http\Resources;

use App\Models\Extra;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExtraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'code'          => $this->code,
            'name'          => __($this->name),
            'description'   => $this->description ? __($this->description) : null,
            'pricing_type'  => $this->pricing_type,
            'pricing_label' => __(Extra::PRICING_TYPES[$this->pricing_type] ?? $this->pricing_type),
            'price'         => (float) $this->price,
            'max_quantity'  => $this->max_quantity,
            'is_active'     => $this->is_active,
        ];
    }
}
