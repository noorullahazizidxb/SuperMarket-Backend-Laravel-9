<?php

namespace App\Http\Resources;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Account */
class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'balance' => $this->balance,
            'is_cash_register' => (bool) $this->is_cash_register,
            'purchased' => (float) $this->purchased,
            'paid' => (float) $this->paid,
            'owed' => (float) $this->owed,
        ];
    }
}
