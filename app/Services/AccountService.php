<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Validation\ValidationException;

/** The only place account balances change. Callers must run inside a transaction. */
class AccountService
{
    public function cashRegister(): Account
    {
        return Account::query()->where('is_cash_register', true)->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['account' => 'No cash register account is configured.']);
    }

    public function deposit(int|Account $account, float $amount): void
    {
        $this->locked($account)->increment('balance', round($amount, 2));
    }

    public function withdraw(int|Account $account, float $amount, string $field = 'account_id'): void
    {
        $locked = $this->locked($account);

        if (round($amount, 2) > $locked->balance) {
            throw ValidationException::withMessages([
                $field => "Not enough money in \"{$locked->name}\": {$locked->balance} available.",
            ]);
        }

        $locked->decrement('balance', round($amount, 2));
    }

    private function locked(int|Account $account): Account
    {
        return Account::query()->lockForUpdate()->findOrFail($account instanceof Account ? $account->id : $account);
    }
}
