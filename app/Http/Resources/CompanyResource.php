<?php

namespace App\Http\Resources;

use App\Models\Company;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Company */
class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone_numbers' => $this->phone_numbers,
            'info' => $this->info,
            'logo_url' => ImageStorage::url($this->logo_path),
            'contract_total' => (float) $this->contract_total,
            'paid_total' => (float) $this->paid_total,
            'debt_total' => (float) $this->debt_total,
            'salesmen' => SalesmanResource::collection($this->whenLoaded('salesmen')),
        ];
    }
}
