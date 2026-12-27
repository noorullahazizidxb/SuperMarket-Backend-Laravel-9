<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Stores validated images under public/ using random names, keeping the legacy relative paths. */
class ImageStorage
{
    public function replace(?string $current, ?UploadedFile $file, string $folder): ?string
    {
        if (! $file) {
            return $current;
        }

        $path = $file->store($folder, 'uploads');
        $this->delete($current);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('uploads')->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('uploads')->url($path) : null;
    }
}
