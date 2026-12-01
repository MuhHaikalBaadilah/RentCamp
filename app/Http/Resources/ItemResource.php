<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'daily_rate' => $this->daily_rate,
            'total_stock' => $this->total_stock,
            'available_stock' => $this->available_stock,
            'condition_status' => $this->condition_status,
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
