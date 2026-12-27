<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesmanRequest;
use App\Http\Resources\SalesmanResource;
use App\Models\Salesman;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class SalesmanController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SalesmanResource::collection(Salesman::query()->withPurchaseTotals()->with('company')->orderBy('name')->get());
    }

    public function show(Salesman $salesman): SalesmanResource
    {
        return SalesmanResource::make(Salesman::query()->withPurchaseTotals()->with('company')->findOrFail($salesman->id));
    }

    public function store(SalesmanRequest $request): SalesmanResource
    {
        return SalesmanResource::make(Salesman::create($request->validated())->load('company'));
    }

    public function update(SalesmanRequest $request, Salesman $salesman): SalesmanResource
    {
        $salesman->update($request->validated());

        return SalesmanResource::make($salesman->load('company'));
    }

    public function destroy(Salesman $salesman): Response
    {
        $this->authorize('delete', $salesman);

        if ($salesman->supplierBills()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['salesman' => 'There are bills recorded for this salesman.']);
        }

        $salesman->delete();

        return response()->noContent();
    }
}
