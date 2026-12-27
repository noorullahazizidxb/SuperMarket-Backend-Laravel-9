<?php

namespace App\Services;

use App\Models\StockBatch;
use App\Models\TransactionLine;
use Illuminate\Validation\ValidationException;

/** Moves units between stock batches and bill lines. Callers must run inside a transaction. */
class StockService
{
    /** Takes the line's quantity from the oldest batches first and records its cost. */
    public function consume(TransactionLine $line): void
    {
        $batches = StockBatch::query()
            ->where('product_id', $line->product_id)
            ->where('available_quantity', '>', 0)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $available = (int) $batches->sum('available_quantity');

        if ($available < $line->quantity) {
            $name = $line->product?->name ?? "#{$line->product_id}";

            throw ValidationException::withMessages([
                'quantity' => "Not enough stock for {$name}: {$available} available, {$line->quantity} requested.",
            ]);
        }

        $remaining = $line->quantity;
        $cost = 0.0;

        foreach ($batches as $batch) {
            $take = min($remaining, $batch->available_quantity);
            $batch->decrement('available_quantity', $take);
            $line->movements()->create(['stock_batch_id' => $batch->id, 'quantity' => $take]);
            $cost += $take * $batch->unit_cost;
            $remaining -= $take;

            if ($remaining === 0) {
                break;
            }
        }

        $line->update(['unit_cost' => round($cost / $line->quantity, 4)]);
    }

    /** Puts the line's units back where they came from. */
    public function restore(TransactionLine $line): void
    {
        $remaining = $line->quantity;

        foreach ($line->movements()->get() as $movement) {
            StockBatch::withTrashed()->whereKey($movement->stock_batch_id)->increment('available_quantity', $movement->quantity);
            $remaining -= $movement->quantity;
            $movement->delete();
        }

        if ($remaining > 0) {
            $this->restoreUntracked($line->product_id, $remaining);
        }
    }

    /** Lines created before movements were recorded: refill batches that have room, newest first. */
    private function restoreUntracked(int $productId, int $remaining): void
    {
        $batches = StockBatch::query()->where('product_id', $productId)->orderByDesc('id')->lockForUpdate()->get();

        foreach ($batches as $batch) {
            $take = max(0, min($remaining, $batch->quantity - $batch->available_quantity));
            if ($take > 0) {
                $batch->increment('available_quantity', $take);
                $remaining -= $take;
            }
        }

        if ($remaining > 0) {
            $batches->first()?->increment('available_quantity', $remaining);
        }
    }
}
