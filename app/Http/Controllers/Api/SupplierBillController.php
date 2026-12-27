<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockBatchRequest;
use App\Http\Requests\SupplierBillRequest;
use App\Http\Resources\StockBatchResource;
use App\Http\Resources\SupplierBillResource;
use App\Models\StockBatch;
use App\Models\SupplierBill;
use App\Services\SupplierBillService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SupplierBillController extends Controller
{
    private const HEADER = ['company', 'salesman', 'account'];

    public function __construct(private SupplierBillService $bills) {}

    public function index(): AnonymousResourceCollection
    {
        return SupplierBillResource::collection(SupplierBill::query()->with(self::HEADER)->latest('id')->get());
    }

    public function show(SupplierBill $supplierBill): SupplierBillResource
    {
        return SupplierBillResource::make($supplierBill->load([...self::HEADER, 'batches.product']));
    }

    public function store(SupplierBillRequest $request): SupplierBillResource
    {
        return $this->show($this->bills->create($request->validated()));
    }

    public function update(SupplierBillRequest $request, SupplierBill $supplierBill): SupplierBillResource
    {
        return $this->show($this->bills->update($supplierBill, $request->validated()));
    }

    public function updateBatch(StockBatchRequest $request, StockBatch $batch): StockBatchResource
    {
        return StockBatchResource::make($this->bills->updateBatch($batch, $request->validated()));
    }

    public function destroyBatch(StockBatch $batch): Response
    {
        $this->authorize('delete', $batch->product);
        $this->bills->deleteBatch($batch);

        return response()->noContent();
    }
}
