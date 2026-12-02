<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rental_code' => $this->rental_code,
            'status' => $this->status,
            'rental_date' => $this->rental_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'returned_date' => $this->returned_date?->toDateString(),
            'total_amount' => $this->total_amount,
            'fine_amount' => $this->fine_amount,
            'renter' => new RenterResource($this->whenLoaded('renter')),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($line) => [
                'id' => $line->id,
                'item_id' => $line->item_id,
                'item_name' => $line->item?->name,
                'qty' => $line->qty,
                'daily_rate' => $line->daily_rate,
                'subtotal' => $line->subtotal,
                'return_condition' => $line->return_condition,
            ])),
        ];
    }
}
