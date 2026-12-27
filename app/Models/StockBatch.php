<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/** A quantity of one product received under one supplier bill. */
/**
 * @property int $id
 * @property string $bill_number
 * @property int $product_id
 * @property int $quantity
 * @property float $unit_cost
 * @property float $total_cost
 * @property int $available_quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property string|null $deleted_by
 */
class StockBatch extends Model
{
    use SoftDeletes;

    protected $fillable = ['bill_number', 'product_id', 'quantity', 'unit_cost', 'total_cost', 'available_quantity'];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'quantity' => 'integer',
            'available_quantity' => 'integer',
            'unit_cost' => 'float',
            'total_cost' => 'float',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function isUntouched(): bool
    {
        return $this->available_quantity === $this->quantity;
    }
}
