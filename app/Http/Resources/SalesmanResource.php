<?php

namespace App\Http\Resources;

use App\Models\Salesman;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Salesman */
class SalesmanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'company_id' => $this->company_id,
            'company_name' => $this->whenLoaded('company', fn () => $this->company?->name),
            'phone_numbers' => $this->phone_numbers,
            'contract_total' => (float) $this->contract_total,
            'paid_total' => (float) $this->paid_total,
            'debt_total' => (float) $this->debt_total,
        ];
    }
}
