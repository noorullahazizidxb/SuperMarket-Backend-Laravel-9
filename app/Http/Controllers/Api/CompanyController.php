<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Services\ImageStorage;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    public function __construct(private ImageStorage $images) {}

    public function index(): AnonymousResourceCollection
    {
        return CompanyResource::collection(Company::query()->withPurchaseTotals()->with('salesmen')->orderBy('name')->get());
    }

    public function show(Company $company): CompanyResource
    {
        return CompanyResource::make(Company::query()->withPurchaseTotals()->with('salesmen')->findOrFail($company->id));
    }

    public function store(CompanyRequest $request): CompanyResource
    {
        return CompanyResource::make($this->save(new Company, $request));
    }

    public function update(CompanyRequest $request, Company $company): CompanyResource
    {
        return CompanyResource::make($this->save($company, $request));
    }

    public function destroy(Company $company): Response
    {
        $this->authorize('delete', $company);

        if ($company->supplierBills()->withTrashed()->exists() || $company->salesmen()->exists()) {
            throw ValidationException::withMessages(['company' => 'This company still has bills or salesmen.']);
        }

        $company->delete();
        $this->images->delete($company->logo_path);

        return response()->noContent();
    }

    private function save(Company $company, CompanyRequest $request): Company
    {
        $company->fill($request->safe()->only(['name', 'phone_numbers', 'info']));
        $company->logo_path = $this->images->replace($company->logo_path, $request->file('logo'), 'Companies');
        $company->save();

        return $company;
    }
}
