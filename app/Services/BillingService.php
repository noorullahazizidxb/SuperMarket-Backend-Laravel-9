<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\Sale;
use App\Models\TransactionLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Cash sales and customer loans: stock, bill numbers and cash, always in one transaction. */
class BillingService
{
    private const ATTEMPTS = 3;

    public function __construct(private StockService $stock, private AccountService $accounts) {}

    /**
     * @param  class-string<Sale|Loan>  $type
     * @param  list<array{product_id:int,quantity:int,unit_price:float|int|string}>  $items
     * @return Collection<int, TransactionLine>
     */
    public function checkout(string $type, int $customerId, array $items, ?int $userId): Collection
    {
        return DB::transaction(function () use ($type, $customerId, $items, $userId) {
            // Locking the register first serialises checkouts, so bill numbers cannot collide.
            $register = $this->accounts->cashRegister();
            $billNumber = $this->nextBillNumber($type);

            $lines = collect($items)->map(function (array $item) use ($type, $customerId, $billNumber, $userId) {
                $line = $type::create([
                    ...$this->priced($item['quantity'], $item['unit_price']),
                    'bill_number' => $billNumber,
                    'customer_id' => $customerId,
                    'product_id' => $item['product_id'],
                    'user_id' => $userId,
                ]);
                $this->stock->consume($line);

                return $line;
            });

            if ($lines->first()->isPaid()) {
                $this->accounts->deposit($register, $lines->sum('total_price'));
            }

            return $lines;
        }, self::ATTEMPTS);
    }

    /** @param  array{product_id?:int,customer_id?:int,quantity?:int,unit_price?:float}  $changes */
    public function updateLine(TransactionLine $line, array $changes): TransactionLine
    {
        return DB::transaction(function () use ($line, $changes) {
            $register = $this->accounts->cashRegister();
            $line = $line::query()->lockForUpdate()->findOrFail($line->id);
            $previousTotal = $line->total_price;

            $productId = (int) ($changes['product_id'] ?? $line->product_id);
            $quantity = (int) ($changes['quantity'] ?? $line->quantity);
            $stockChanged = $productId !== $line->product_id || $quantity !== $line->quantity;

            if ($stockChanged) {
                $this->stock->restore($line);
            }

            $line->fill([
                ...$this->priced($quantity, $changes['unit_price'] ?? $line->unit_price),
                'product_id' => $productId,
                'customer_id' => $changes['customer_id'] ?? $line->customer_id,
            ])->save();

            if ($stockChanged) {
                $this->stock->consume($line->unsetRelation('product'));
            }

            if ($line->isPaid()) {
                $difference = round($line->total_price - $previousTotal, 2);
                $difference >= 0
                    ? $this->accounts->deposit($register, $difference)
                    : $this->accounts->withdraw($register, -$difference, 'unit_price');
            }

            return $line;
        }, self::ATTEMPTS);
    }

    /** Removes an unpaid loan line and returns its stock. */
    public function cancelLoan(Loan $loan): void
    {
        DB::transaction(function () use ($loan) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->id);
            $this->stock->restore($loan);
            $loan->delete();
        }, self::ATTEMPTS);
    }

    /** Turns a loan line into a sale and receives the money. Stock already left when the loan was made. */
    public function payLoan(Loan $loan, ?int $userId): Sale
    {
        return DB::transaction(function () use ($loan, $userId) {
            $register = $this->accounts->cashRegister();
            // Re-read under lock: a second payment of the same loan finds it gone and gets a 404.
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            $sale = Sale::create([
                ...$loan->only(['customer_id', 'product_id', 'quantity', 'unit_price', 'total_price', 'unit_cost']),
                'bill_number' => $this->nextBillNumber(Sale::class),
                'user_id' => $userId,
            ]);
            $loan->movements()->update(['line_type' => $sale->getMorphClass(), 'line_id' => $sale->id]);
            $loan->delete();
            $this->accounts->deposit($register, $sale->total_price);

            return $sale;
        }, self::ATTEMPTS);
    }

    /** @param  class-string<TransactionLine>  $type */
    private function nextBillNumber(string $type): int
    {
        // Soft-deleted lines count too, so a number is never issued twice.
        return (int) $type::withTrashed()->lockForUpdate()->max('bill_number') + 1;
    }

    private function priced(int $quantity, float|int|string $unitPrice): array
    {
        return [
            'quantity' => $quantity,
            'unit_price' => round((float) $unitPrice, 2),
            'total_price' => round($quantity * (float) $unitPrice, 2),
        ];
    }
}
