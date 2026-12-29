<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Http\Request;

/**
 * Mehmon kurs sahifasidagi tugma orqali kelsa (?kurs=...), hisobi ochilgach
 * shu kursga o'zi yoziladi. Istak seansda turadi: begona havolaning o'zi hech kimni kursga yozmaydi.
 */
final class JoinIntent
{
    private const KEY = 'join_course';

    public static function remember(Request $request): void
    {
        $slug = $request->string('kurs')->toString();

        if ($slug !== '' && $course = Course::published()->where('slug', $slug)->first()) {
            $request->session()->put(self::KEY, $course->slug);
            $request->session()->put('url.intended', route('courses.join', $course));
        }
    }

    public static function take(Request $request, Course $course): bool
    {
        return $request->session()->pull(self::KEY) === $course->slug;
    }
}
