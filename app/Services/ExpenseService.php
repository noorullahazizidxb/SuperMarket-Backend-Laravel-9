<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(private AccountService $accounts) {}

    public function create(array $data, int $userId): Expense
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->accounts->withdraw((int) $data['account_id'], (float) $data['amount'], 'amount');

            return Expense::create([...$data, 'user_id' => $userId]);
        }, 3);
    }

    public function update(Expense $expense, array $data): Expense
    {
        return DB::transaction(function () use ($expense, $data) {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            $this->accounts->deposit($expense->account_id, $expense->amount);
            $this->accounts->withdraw((int) $data['account_id'], (float) $data['amount'], 'amount');
            $expense->update($data);

            return $expense;
        }, 3);
    }

    public function delete(Expense $expense): void
    {
        DB::transaction(function () use ($expense) {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            $this->accounts->deposit($expense->account_id, $expense->amount);
            $expense->delete();
        }, 3);
    }
}
