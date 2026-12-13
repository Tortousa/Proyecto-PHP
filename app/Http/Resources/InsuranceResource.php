<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InsuranceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'code'        => $this->code,
            'name'        => __($this->name),
            'description' => $this->description ? __($this->description) : null,
            'daily_price' => (float) $this->daily_price,
            'deductible'  => (float) $this->deductible,
            'is_active'   => $this->is_active,
        ];
    }
}
