<?php

namespace App\Http\Resources;

use App\Models\AppSetting;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AppSetting */
class SettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'theme' => $this->theme,
            'logo_url' => ImageStorage::url($this->logo_path),
            'store_name' => config('supermarket.store_name'),
            'currency' => config('supermarket.currency'),
            'low_stock_threshold' => config('supermarket.low_stock_threshold'),
            'presets' => collect(config('themes.presets'))->map(fn (array $p, string $key) => ['key' => $key] + $p)->values(),
        ];
    }
}
