<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Customer extends Model
{
    protected $fillable = ['name', 'phone'];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}
