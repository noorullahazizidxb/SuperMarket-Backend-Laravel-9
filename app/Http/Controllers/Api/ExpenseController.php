<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $expenses) {}

    public function index(): AnonymousResourceCollection
    {
        return ExpenseResource::collection(Expense::query()->with(['user', 'account'])->latest('id')->get());
    }

    public function store(ExpenseRequest $request): ExpenseResource
    {
        // The spender is always the signed-in user, never a value from the request.
        $expense = $this->expenses->create($request->validated(), $request->user()->id);

        return ExpenseResource::make($expense->load(['user', 'account']));
    }

    public function update(ExpenseRequest $request, Expense $expense): ExpenseResource
    {
        return ExpenseResource::make($this->expenses->update($expense, $request->validated())->load(['user', 'account']));
    }

    public function destroy(Expense $expense): Response
    {
        $this->authorize('delete', $expense);
        $this->expenses->delete($expense);

        return response()->noContent();
    }
}
