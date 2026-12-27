<?php

namespace App\Http\Resources;

use App\Models\SupplierBill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SupplierBill */
class SupplierBillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bill_number' => $this->bill_number,
            'company_id' => $this->company_id,
            'company_name' => $this->company?->name,
            'salesman_id' => $this->salesman_id,
            'salesman_name' => $this->salesman?->name,
            'account_id' => $this->account_id,
            'account_name' => $this->account?->name,
            'total_amount' => $this->total_amount,
            'paid_amount' => $this->paid_amount,
            'remaining_amount' => $this->remaining_amount,
            'created_at' => $this->created_at,
            'items' => StockBatchResource::collection($this->whenLoaded('batches')),
        ];
    }
}
