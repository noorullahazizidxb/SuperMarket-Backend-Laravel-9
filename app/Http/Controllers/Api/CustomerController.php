<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CustomerResource::collection($this->withTotals()->orderBy('name')->get());
    }

    public function show(Customer $customer): CustomerResource
    {
        $recent = fn ($q) => $q->with(['product', 'customer'])->latest('id');

        return CustomerResource::make($this->withTotals()->with(['sales' => $recent, 'loans' => $recent])->findOrFail($customer->id));
    }

    public function store(CustomerRequest $request): CustomerResource
    {
        return CustomerResource::make(Customer::create($request->validated()));
    }

    public function update(CustomerRequest $request, Customer $customer): CustomerResource
    {
        $customer->update($request->validated());

        return CustomerResource::make($customer);
    }

    public function destroy(Customer $customer): Response
    {
        $this->authorize('delete', $customer);

        if ($customer->sales()->withTrashed()->exists() || $customer->loans()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['customer' => 'This customer has sales or loans and cannot be deleted.']);
        }

        $customer->delete();

        return response()->noContent();
    }

    private function withTotals(): Builder
    {
        return Customer::query()
            ->withSum('sales as items_sold', 'quantity')
            ->withSum('loans as items_loaned', 'quantity')
            ->withSum('sales as sales_total', 'total_price')
            ->withSum('loans as loans_total', 'total_price');
    }
}
