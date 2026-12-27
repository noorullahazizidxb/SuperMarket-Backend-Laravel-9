<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $bill_number
 * @property int $company_id
 * @property int $salesman_id
 * @property float $total_amount
 * @property float $paid_amount
 * @property float $remaining_amount
 * @property int $account_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property string|null $deleted_by
 */
class SupplierBill extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bill_number', 'company_id', 'salesman_id', 'account_id',
        'total_amount', 'paid_amount', 'remaining_amount',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'salesman_id' => 'integer',
            'account_id' => 'integer',
            'total_amount' => 'float',
            'paid_amount' => 'float',
            'remaining_amount' => 'float',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class, 'bill_number', 'bill_number');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
