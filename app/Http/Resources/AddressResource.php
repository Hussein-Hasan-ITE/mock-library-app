<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'city' => $this->city,
            'area' => $this->area,
            'street' => $this->street,
            'details' => $this->details,
        ];
    }
}
