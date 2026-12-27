<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property float|null $sale_price
 * @property string $description
 * @property string|null $image_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property string|null $deleted_by
 * @property string|null $barcode
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'description', 'sale_price', 'image_path', 'barcode'];

    protected function casts(): array
    {
        return ['sale_price' => 'float'];
    }

    public function stockBatches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    #[Scope]
    protected function withStockTotals(Builder $query): void
    {
        $query->withSum('stockBatches as available', 'available_quantity')
            ->withSum('sales as sold', 'quantity')
            ->withSum('loans as loaned', 'quantity');
    }

    /** Products whose stock across all batches is below the configured threshold. */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->whereRaw(
            '(select coalesce(sum(available_quantity), 0) from stock_batches
              where stock_batches.product_id = products.id and stock_batches.deleted_at is null) < ?',
            [config('supermarket.low_stock_threshold')],
        );
    }
}
