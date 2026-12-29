<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Saytda hammaga ko'rinadigan rasm: ochiq papkada turadi. */
final class Picture
{
    public const DISK = 'public';

    public const DIRECTORY = 'covers';

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const RULES = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=6000,max_height=6000'];

    public static function url(?string $path): ?string
    {
        return $path ? '/storage/'.$path : null;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * Rasmni kichraytirib, WebP qilib qayta chizadi: sahifa tez ochiladi va rasm ichidagi
     * joylashuv kabi yashirin ma'lumot qolmaydi. Yangi yo'lni qaytaradi, chizib bo'lmasa null.
     */
    public static function shrink(string $path, int $maxWidth): ?string
    {
        $disk = Storage::disk(self::DISK);
        $image = @imagecreatefromstring((string) $disk->get($path));

        if (! $image instanceof GdImage) {
            return null;
        }

        $image = self::upright($image, $disk->path($path));
        if (imagesx($image) > $maxWidth) {
            $image = imagescale($image, $maxWidth, -1, IMG_BICUBIC);
        }
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, 84);
        $new = self::DIRECTORY.'/'.Str::random(40).'.webp';
        $disk->put($new, (string) ob_get_clean());
        $disk->delete($path);

        return $new;
    }

    /** Telefon rasmni yon tomoni bilan saqlab, burilishini alohida yozib qo'yadi. */
    public static function upright(GdImage $image, string $file): GdImage
    {
        $turn = match ((@exif_read_data($file) ?: [])['Orientation'] ?? 1) {
            3 => 180, 6 => 270, 8 => 90, default => 0,
        };

        return $turn ? imagerotate($image, $turn, 0) : $image;
    }
}
