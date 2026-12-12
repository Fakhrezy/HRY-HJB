<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Simpan foto unggahan ke disk public, diperkecil ke lebar maks. dan dikonversi WebP (GD). */
class Image
{
    public static function store(UploadedFile $file, string $dir, int $maxWidth = 1200): string
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()))
            ?: throw new RuntimeException('File bukan gambar yang valid.');

        if (imagesx($src) > $maxWidth) {
            $resized = imagescale($src, $maxWidth);
            imagedestroy($src);
            $src = $resized;
        }

        ob_start();
        imagewebp($src, null, 82);
        imagedestroy($src);
        $path = trim($dir, '/').'/'.Str::random(32).'.webp';
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }
}
