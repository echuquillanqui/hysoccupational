<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PrivateImage
{
    public static function dataUri(?string $path): ?string
    {
        $disk = Storage::disk('local');
        if (!$path || !$disk->exists($path)) {
            return null;
        }
        $contents = $disk->get($path);
        $image = $contents ? @getimagesizefromstring($contents) : false;
        $mime = $image['mime'] ?? null;

        return in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)
            ? 'data:'.$mime.';base64,'.base64_encode($contents) : null;
    }
}
