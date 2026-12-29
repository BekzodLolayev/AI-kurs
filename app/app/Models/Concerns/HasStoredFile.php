<?php

namespace App\Models\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Diskdagi fayli bor yozuv: "path" va "title" ustunlari. */
trait HasStoredFile
{
    use Translatable;

    /** Fayllar ochiq papkada emas: ular faqat ruxsat tekshirilgandan keyin beriladi. */
    public const DISK = 'local';

    protected static function bootHasStoredFile(): void
    {
        static::deleted(fn (self $file) => Storage::disk(self::DISK)->delete($file->path));
    }

    /** Eski faylning o'rniga yangisini qo'yadi. Eskisi yangisi bazaga yozilgandan keyingina o'chadi. */
    public function replaceWith(UploadedFile $file): static
    {
        $old = $this->path;
        $new = $file->store(self::DIRECTORY, self::DISK) ?: throw new RuntimeException('Fayl saqlanmadi.');
        $this->update(['path' => $new]);
        Storage::disk(self::DISK)->delete($old);

        return $this;
    }

    /** Fayl almashtirilsa, manzil ham o'zgaradi: brauzer xotirasidagi eskisi ko'rinib qolmaydi. */
    public function link(string $route): string
    {
        return route($route, [$this, 'v' => substr(md5($this->path), 0, 8)]);
    }

    /** Yuklab olinganda ko'rinadigan nom. */
    public function downloadName(): string
    {
        $title = trim(str_replace(['/', '\\', '%'], ' ', $this->translated('title')));

        return ($title ?: 'fayl').'.'.$this->extension();
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->path, PATHINFO_EXTENSION));
    }

    public function isPdf(): bool
    {
        return $this->extension() === 'pdf';
    }

    /** Fayl qismlab ham beriladi (Range): katta kitobning faqat kerakli betlari yuklanadi. */
    public function respond(string $disposition = 'attachment'): BinaryFileResponse
    {
        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($this->path), 404);

        return response()
            ->download($disk->path($this->path), $this->downloadName(), ['X-Content-Type-Options' => 'nosniff'], $disposition)
            ->setPrivate();
    }
}
