<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Single-row table holding the store-wide appearance. */
/**
 * @property int $id
 * @property string $theme
 * @property string|null $logo_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AppSetting extends Model
{
    protected $fillable = ['theme', 'logo_path'];

    public static function current(): self
    {
        // Re-read after creating: a model that was just created would make resources answer 201.
        static::query()->first() ?? static::query()->create(['theme' => config('themes.default')]);

        return static::query()->firstOrFail();
    }

    /** @return array{name:string,mode:string,primary:string,secondary:string,sidebar:string} */
    public function preset(): array
    {
        return config('themes.presets')[$this->theme] ?? config('themes.presets')[config('themes.default')];
    }
}
