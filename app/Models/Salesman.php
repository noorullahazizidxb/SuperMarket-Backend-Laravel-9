<?php

namespace App\Models;

use App\Models\Concerns\HasPurchaseTotals;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property int $company_id
 * @property string $phone_numbers
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Salesman extends Model
{
    use HasPurchaseTotals;

    protected $table = 'salesmen';

    protected $fillable = ['name', 'company_id', 'phone_numbers'];

    protected function casts(): array
    {
        return ['company_id' => 'integer'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function supplierBills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }
}
