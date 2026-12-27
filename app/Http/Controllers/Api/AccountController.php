<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return AccountResource::collection(Account::query()
            ->withSum('supplierBills as purchased', 'total_amount')
            ->withSum('supplierBills as paid', 'paid_amount')
            ->withSum('supplierBills as owed', 'remaining_amount')
            ->orderBy('id')
            ->get());
    }

    public function store(AccountRequest $request): AccountResource
    {
        $this->authorize('create', Account::class);

        return AccountResource::make(Account::create($request->validated()));
    }

    public function update(AccountRequest $request, Account $account): AccountResource
    {
        $this->authorize('update', $account);
        $account->update($request->validated());

        return AccountResource::make($account);
    }

    public function destroy(Account $account): Response
    {
        $this->authorize('delete', $account);

        if ($account->is_cash_register
            || $account->supplierBills()->withTrashed()->exists()
            || $account->expenses()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'account' => 'The cash register and accounts with bills or expenses cannot be deleted.',
            ]);
        }

        $account->delete();

        return response()->noContent();
    }
}
