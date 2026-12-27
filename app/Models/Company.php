<?php

namespace App\Models;

use App\Models\Concerns\HasPurchaseTotals;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $phone_numbers
 * @property string $info
 * @property string|null $logo_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Company extends Model
{
    use HasPurchaseTotals;

    protected $fillable = ['name', 'phone_numbers', 'info', 'logo_path'];

    public function salesmen(): HasMany
    {
        return $this->hasMany(Salesman::class);
    }

    public function supplierBills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }
}
