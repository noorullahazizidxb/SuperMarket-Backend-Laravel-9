<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Records which batch a sale or loan line took its units from, so they can be returned exactly. */
/**
 * @property int $id
 * @property string $line_type
 * @property int $line_id
 * @property int $stock_batch_id
 * @property int $quantity
 */
class StockMovement extends Model
{
    public $timestamps = false;

    protected $fillable = ['stock_batch_id', 'quantity'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
