<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Customer */
class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'items_sold' => (int) $this->items_sold,
            'items_loaned' => (int) $this->items_loaned,
            'sales_total' => (float) $this->sales_total,
            'loans_total' => (float) $this->loans_total,
            'sales' => LineResource::collection($this->whenLoaded('sales')),
            'loans' => LineResource::collection($this->whenLoaded('loans')),
        ];
    }
}
