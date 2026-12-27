<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'sale_price' => $this->sale_price,
            'barcode' => $this->barcode,
            'image_url' => ImageStorage::url($this->image_path),
            $this->mergeWhen($this->resource->hasAttribute('available'), fn () => [
                'available' => (int) $this->available,
                'sold' => (int) $this->sold,
                'loaned' => (int) $this->loaned,
                'low_stock' => (int) $this->available < config('supermarket.low_stock_threshold'),
            ]),
            'batches' => StockBatchResource::collection($this->whenLoaded('stockBatches')),
        ];
    }
}
