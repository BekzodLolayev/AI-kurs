<?php

namespace App\MoonShine;

use App\Support\Picture;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use MoonShine\UI\Fields\Image;

/** Formadagi rasm maydoni: yuklash, almashtirish va olib tashlash. */
final class PictureField
{
    public static function make(string $label, string $column, int $maxWidth): Image
    {
        return Image::make($label, $column)
            ->disk(Picture::DISK)
            ->dir(Picture::DIRECTORY)
            ->allowedExtensions(Picture::EXTENSIONS)
            ->removable()
            ->onAfterApply(function (Model $item, mixed $file) use ($column, $maxWidth): Model {
                if ($file instanceof UploadedFile) {
                    $original = $item->getAttribute($column);
                    $path = Picture::shrink($original, $maxWidth);
                    $path ?? Picture::delete($original);
                    $item->forceFill([$column => $path])->save();
                    $path ?? throw ValidationException::withMessages([$column => __('panel.error.picture')]);
                }

                return $item;
            });
    }
}
