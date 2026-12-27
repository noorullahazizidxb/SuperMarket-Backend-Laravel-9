<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'avatar_url' => ImageStorage::url($this->avatar_path),
            'expenses_total' => $this->whenAggregated('expenses', 'amount', 'sum', fn ($v) => (float) $v),
        ];
    }
}
