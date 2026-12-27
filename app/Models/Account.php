<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property float $balance
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_cash_register
 */
class Account extends Model
{
    // `is_cash_register` marks the drawer that receives sale money; it is never user-assignable.
    protected $fillable = ['name', 'balance'];

    protected function casts(): array
    {
        return ['balance' => 'float', 'is_cash_register' => 'boolean'];
    }

    public function supplierBills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
