<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** Shared by companies and their salesmen, both of which own supplier bills. */
trait HasPurchaseTotals
{
    #[Scope]
    protected function withPurchaseTotals(Builder $query): void
    {
        $query->withSum('supplierBills as contract_total', 'total_amount')
            ->withSum('supplierBills as paid_total', 'paid_amount')
            ->withSum('supplierBills as debt_total', 'remaining_amount');
    }
}
