<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Loan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SupplierBill;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Read-only figures for the dashboard and the PDF reports. */
class ReportService
{
    /** Profit of a line is what it sold for minus what those units cost. */
    private const PROFIT = 'sum(total_price - quantity * unit_cost)';

    public function dashboard(): array
    {
        $today = [now()->startOfDay(), now()->endOfDay()];
        $month = [now()->startOfMonth(), now()->endOfMonth()];

        return [
            'totals' => [
                'sales' => $this->money(Sale::query()->sum('total_price')),
                'loans' => $this->money(Loan::query()->sum('total_price')),
                'investments' => $this->money(SupplierBill::query()->sum('total_amount')),
                'own_investments' => $this->money(SupplierBill::query()->sum('paid_amount')),
                'supplier_debt' => $this->money(SupplierBill::query()->sum('remaining_amount')),
                'profit' => $this->profit(),
            ],
            'today' => [
                'sales' => $this->money(Sale::query()->whereBetween('created_at', $today)->sum('total_price')),
                'loans' => $this->money(Loan::query()->whereBetween('created_at', $today)->sum('total_price')),
                'profit' => $this->profit($today),
            ],
            'month_profit' => $this->profit($month),
            'monthly' => $this->monthly(now()->year),
            'daily_sales' => $this->dailySales(14),
            'top_products' => $this->topProducts(5),
            'accounts' => $this->accounts(),
            'low_stock_count' => Product::query()->lowStock()->count(),
        ];
    }

    private function money(mixed $value): float
    {
        return round((float) $value, 2);
    }

    /** @param  array{Carbon,Carbon}|null  $between */
    private function profit(?array $between = null): float
    {
        return $this->money(Sale::query()
            ->when($between, fn ($q) => $q->whereBetween('created_at', $between))
            ->selectRaw(self::PROFIT.' as value')
            ->value('value'));
    }

    /** @return list<array{month:int,sales:float,loans:float,imports:float,profit:float}> */
    private function monthly(int $year): array
    {
        $byMonth = fn ($query, string $expression) => $query
            ->whereYear('created_at', $year)
            ->selectRaw("month(created_at) as m, {$expression} as value")
            ->groupBy('m')
            ->pluck('value', 'm');

        $sales = $byMonth(Sale::query(), 'sum(total_price)');
        $loans = $byMonth(Loan::query(), 'sum(total_price)');
        $imports = $byMonth(SupplierBill::query(), 'sum(total_amount)');
        $profit = $byMonth(Sale::query(), self::PROFIT);

        return array_map(fn (int $m) => [
            'month' => $m,
            'sales' => $this->money($sales[$m] ?? 0),
            'loans' => $this->money($loans[$m] ?? 0),
            'imports' => $this->money($imports[$m] ?? 0),
            'profit' => $this->money($profit[$m] ?? 0),
        ], range(1, 12));
    }

    private function dailySales(int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $totals = Sale::query()->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as d, sum(total_price) as value')
            ->groupBy('d')
            ->pluck('value', 'd');

        return collect(range(0, $days - 1))->map(function (int $offset) use ($from, $totals) {
            $date = $from->copy()->addDays($offset)->toDateString();

            return ['date' => $date, 'sales' => $this->money($totals[$date] ?? 0)];
        })->all();
    }

    private function topProducts(int $limit): array
    {
        return Sale::query()
            ->join('products', 'products.id', '=', 'sales.product_id')
            ->select('products.name', DB::raw('sum(sales.quantity) as quantity'), DB::raw('sum(sales.total_price) as revenue'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'quantity' => (int) $row->quantity, 'revenue' => $this->money($row->revenue)])
            ->all();
    }

    private function accounts(): array
    {
        return Account::query()
            ->withSum('supplierBills as purchased', 'total_amount')
            ->withSum('supplierBills as paid', 'paid_amount')
            ->withSum('supplierBills as owed', 'remaining_amount')
            ->withSum('expenses as expenses_total', 'amount')
            ->orderBy('id')
            ->get()
            ->map(fn (Account $a) => [
                'id' => $a->id,
                'name' => $a->name,
                'balance' => $a->balance,
                'purchased' => $this->money($a->purchased),
                'paid' => $this->money($a->paid),
                'owed' => $this->money($a->owed),
                'expenses' => $this->money($a->expenses_total),
            ])
            ->all();
    }
}
