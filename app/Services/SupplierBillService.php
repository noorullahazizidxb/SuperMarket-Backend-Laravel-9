<?php

namespace App\Services;

use App\Models\StockBatch;
use App\Models\SupplierBill;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Goods received from suppliers: stock batches, the bill and the paying account stay consistent. */
class SupplierBillService
{
    public function __construct(private AccountService $accounts) {}

    public function create(array $data): SupplierBill
    {
        return DB::transaction(function () use ($data) {
            $items = collect($data['items']);
            $total = round($items->sum('total_cost'), 2);
            $paid = round((float) $data['paid_amount'], 2);

            $this->assertBillNumberFree($data['bill_number']);
            $this->assertPaidWithinTotal($paid, $total);
            $this->accounts->withdraw((int) $data['account_id'], $paid);

            $bill = SupplierBill::create([
                ...collect($data)->only(['bill_number', 'company_id', 'salesman_id', 'account_id'])->all(),
                'total_amount' => $total,
                'paid_amount' => $paid,
                'remaining_amount' => round($total - $paid, 2),
            ]);

            foreach ($items as $item) {
                StockBatch::create([
                    'bill_number' => $bill->bill_number,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'available_quantity' => $item['quantity'],
                    'total_cost' => $item['total_cost'],
                    'unit_cost' => round($item['total_cost'] / $item['quantity'], 4),
                ]);
            }

            return $bill;
        }, 3);
    }

    /** Changes the header: number, supplier, amount paid and paying account. */
    public function update(SupplierBill $bill, array $data): SupplierBill
    {
        return DB::transaction(function () use ($bill, $data) {
            $bill = SupplierBill::query()->lockForUpdate()->findOrFail($bill->id);
            $paid = round((float) $data['paid_amount'], 2);
            $this->assertPaidWithinTotal($paid, $bill->total_amount);

            if ($data['bill_number'] !== $bill->bill_number) {
                $this->assertBillNumberFree($data['bill_number']);
                StockBatch::withTrashed()->where('bill_number', $bill->bill_number)->update(['bill_number' => $data['bill_number']]);
            }

            // Reverse the old payment, then apply the new one: correct for any amount/account change.
            $this->accounts->deposit($bill->account_id, $bill->paid_amount);
            $this->accounts->withdraw((int) $data['account_id'], $paid);

            $bill->update([
                ...collect($data)->only(['bill_number', 'company_id', 'salesman_id', 'account_id'])->all(),
                'paid_amount' => $paid,
                'remaining_amount' => round($bill->total_amount - $paid, 2),
            ]);

            return $bill;
        }, 3);
    }

    public function updateBatch(StockBatch $batch, array $data): StockBatch
    {
        return DB::transaction(function () use ($batch, $data) {
            $batch = $this->lockUntouched($batch);
            $batch->update([
                'product_id' => $data['product_id'],
                'quantity' => $data['quantity'],
                'available_quantity' => $data['quantity'],
                'total_cost' => $data['total_cost'],
                'unit_cost' => round($data['total_cost'] / $data['quantity'], 4),
            ]);
            $this->recalculate($batch->bill_number);

            return $batch;
        }, 3);
    }

    public function deleteBatch(StockBatch $batch): void
    {
        DB::transaction(function () use ($batch) {
            $batch = $this->lockUntouched($batch);
            $bill = SupplierBill::query()->where('bill_number', $batch->bill_number)->lockForUpdate()->first();

            if ($bill && $bill->remaining_amount > 0) {
                throw ValidationException::withMessages(['batch' => 'Settle the bill before removing items from it.']);
            }

            $batch->delete();
            $this->recalculate($batch->bill_number);
        }, 3);
    }

    /** Re-derives the bill totals from its items; any over-payment goes back to the paying account. */
    private function recalculate(string $billNumber): void
    {
        $bill = SupplierBill::query()->where('bill_number', $billNumber)->lockForUpdate()->first();
        if (! $bill) {
            return;
        }

        $total = round((float) $bill->batches()->sum('total_cost'), 2);
        $paid = min($bill->paid_amount, $total);

        if ($paid < $bill->paid_amount) {
            $this->accounts->deposit($bill->account_id, $bill->paid_amount - $paid);
        }

        $bill->update(['total_amount' => $total, 'paid_amount' => $paid, 'remaining_amount' => round($total - $paid, 2)]);
    }

    private function lockUntouched(StockBatch $batch): StockBatch
    {
        $batch = StockBatch::query()->lockForUpdate()->findOrFail($batch->id);

        if (! $batch->isUntouched()) {
            throw ValidationException::withMessages(['batch' => 'Some of these units have already been sold or loaned.']);
        }

        return $batch;
    }

    private function assertBillNumberFree(string $number): void
    {
        if (SupplierBill::withTrashed()->where('bill_number', $number)->exists()
            || StockBatch::query()->where('bill_number', $number)->exists()) {
            throw ValidationException::withMessages(['bill_number' => 'This bill number is already in use.']);
        }
    }

    private function assertPaidWithinTotal(float $paid, float $total): void
    {
        if ($paid > $total) {
            throw ValidationException::withMessages(['paid_amount' => 'You cannot pay more than the bill total.']);
        }
    }
}
