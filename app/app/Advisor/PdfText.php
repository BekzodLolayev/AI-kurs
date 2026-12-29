<?php

namespace App\Advisor;

use App\Models\Book;
use App\Models\LessonFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** PDF fayllarning matni. Bir marta o'qiladi va diskda saqlanadi: fayl almashsa, yo'li ham almashadi. */
final class PdfText
{
    private const DIRECTORY = 'advisor-texts';

    private const SECONDS = 60;

    /** @return list<string> har bir betning matni. Rasm qilib skanerlangan betda matn bo'lmaydi. */
    public static function pages(string $path): array
    {
        $disk = Storage::disk(LessonFile::DISK);
        $stored = self::storedPath($path);

        if (! $disk->exists($stored)) {
            if (! $disk->exists($path)) {
                return [];
            }
            $disk->put($stored, self::extract($disk->path($path)));
        }

        return array_map(trim(...), explode("\f", rtrim((string) $disk->get($stored), "\f\n ")));
    }

    /** Birinchi savol bergan odam kutib qolmasin: yangi fayllar oldindan o'qiladi, o'chganlariniki tozalanadi. */
    public static function prepare(): void
    {
        $paths = Book::query()->pluck('path')
            ->concat(LessonFile::query()->pluck('path'))
            ->filter(fn (string $path) => strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf');
        $paths->each(fn (string $path) => self::pages($path));

        $disk = Storage::disk(LessonFile::DISK);
        $disk->delete(array_diff($disk->files(self::DIRECTORY), $paths->map(self::storedPath(...))->all()));
    }

    private static function storedPath(string $path): string
    {
        return self::DIRECTORY.'/'.md5($path).'.txt';
    }

    /** O'qib bo'lmaydigan fayl bo'sh matn beradi va qayta-qayta urinilmaydi. */
    private static function extract(string $file): string
    {
        try {
            $result = Process::timeout(self::SECONDS)->run(['pdftotext', '-enc', 'UTF-8', $file, '-']);
        } catch (Throwable $e) {
            Log::warning('PDF matni o\'qilmadi', ['error' => $e::class]);

            return '';
        }

        return $result->successful() ? mb_scrub($result->output(), 'UTF-8') : '';
    }
}
