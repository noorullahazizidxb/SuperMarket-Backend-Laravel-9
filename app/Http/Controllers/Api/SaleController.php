<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\LineUpdateRequest;
use App\Http\Resources\LineResource;
use App\Models\Sale;
use App\Services\PdfService;
use Illuminate\Http\Response;

class SaleController extends LineController
{
    protected function type(): string
    {
        return Sale::class;
    }

    public function update(LineUpdateRequest $request, Sale $sale): LineResource
    {
        return $this->updateLine($request, $sale);
    }

    public function receipt(Sale $sale, PdfService $pdf): Response
    {
        return $this->receiptFor($sale, $pdf);
    }
}
