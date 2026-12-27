<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One product on a customer bill. A cash sale and a credit loan differ only in when money is received.
 *
 * @property int $id
 * @property int $bill_number
 * @property int $customer_id
 * @property int $product_id
 * @property int $quantity
 * @property float $unit_price
 * @property float $total_price
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property string|null $deleted_by
 * @property float $unit_cost
 * @property int|null $user_id
 */
abstract class TransactionLine extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bill_number', 'customer_id', 'product_id', 'quantity',
        'unit_price', 'total_price', 'unit_cost', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'bill_number' => 'integer',
            'customer_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'float',
            'total_price' => 'float',
            'unit_cost' => 'float',
        ];
    }

    /** Whether the money for this line is already in the cash register. */
    abstract public function isPaid(): bool;

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'line');
    }

    #[Scope]
    protected function between(Builder $query, ?string $from, ?string $to): void
    {
        $query->when($from, fn ($q) => $q->whereDate($this->getTable().'.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate($this->getTable().'.created_at', '<=', $to));
    }

    #[Scope]
    protected function matching(Builder $query, ?string $term): void
    {
        $query->when($term, function (Builder $q) use ($term) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $q->where(fn (Builder $any) => $any
                ->when(ctype_digit($term), fn ($n) => $n->where('bill_number', (int) $term))
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $like))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like)));
        });
    }

    /** All lines printed on the same receipt. Bill number 0 marks legacy lines that never had a bill. */
    public function billLines()
    {
        return static::query()
            ->with(['product', 'customer'])
            ->when(
                $this->bill_number > 0,
                fn ($q) => $q->where('bill_number', $this->bill_number)->where('customer_id', $this->customer_id),
                fn ($q) => $q->whereKey($this->getKey()),
            )
            ->orderBy('id')
            ->get();
    }
}
