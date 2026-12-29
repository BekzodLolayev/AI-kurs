<?php

namespace App\Advisor;

use App\Enums\CourseStatus;
use App\Http\Controllers\Auth\GoogleController;
use App\Learning\CoursePath;
use App\Models\AdvisorFact;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Module;
use App\Models\Quiz;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Maslahatchiga beriladigan ma'lumot. Ruxsat shu yerda hal bo'ladi: odam saytda ocholmaydigan dars
 * matni modelga umuman yuborilmaydi. Test savollari va javoblari hech kimga yuborilmaydi.
 */
final class Knowledge
{
    /** Dars va kitob matnlarining umumiy hajmi. Bundan oshsa, savolga eng yaqin qismlari tanlanadi. */
    public const MAX_CHARS = 120_000;

    /** Hajm oshganda tanlanadigan qismlar jami. */
    private const PICKED_CHARS = 48_000;

    private const PIECE_CHARS = 4_000;

    private const DESCRIPTION_CHARS = 1_500;

    /** Hammaga bir xil qism: kurslar ro'yxati va qo'shimcha javoblar. */
    public readonly string $common;

    /** Shu odam ochishi mumkin bo'lgan dars va kitob matnlari. */
    public readonly string $personal;

    /** @var array<string, array{title: string, url: string}> */
    private array $links = [];

    /** @var list<array{id: string, title: string, text: string}> */
    private array $pieces = [];

    public function __construct(Visitor $visitor, string $question, ?int $room = null)
    {
        $courses = Course::query()->published()
            ->with(['category', 'teacher', 'modules.lessons', 'modules.quizzes' => fn ($quizzes) => $quizzes->has('questions')->withCount('questions')])
            ->orderBy('id')
            ->get();

        $this->common = implode("\n\n", array_filter([
            $this->guide(),
            $this->facts(),
            "# Kurslar\n\n".$courses->map($this->course(...))->implode("\n\n"),
        ]));

        $status = $visitor->user() ? $this->open($visitor, $courses) : '';
        $this->personal = trim($status."\n\n".$this->texts($question, $room === null ? null : max(0, $room - mb_strlen($this->common.$status))));
    }

    /** Model ko'rsatgan manbalardan faqat haqiqatan berilganlari. @return list<array{title: string, url: string}> */
    public function sources(array $ids): array
    {
        return array_values(array_slice(array_intersect_key($this->links, array_flip($ids)), 0, 3));
    }

    private function guide(): string
    {
        $google = GoogleController::isReady() ? ' yoki Google hisobi' : '';

        return <<<TEXT
            # Saytdan foydalanish
            - Kurslarni ko'rish uchun ro'yxatdan o'tiladi: email va parol{$google} bilan. Ro'yxatdan o'tish bepul.
            - Kurs sahifasida "Kursga yozilish" tugmasi bor. Yozilgan kurslar "Mening kurslarim" bo'limida turadi.
            - Darsni ko'rib bo'lgach, "Darsni tugatdim" tugmasi bosiladi. Ketma-ket kursda keyingi dars shundan keyin ochiladi.
            - Test darslar tugagach ochiladi. O'tish bali va urinishlar soni test sahifasida yozilgan.
            - Hamma dars tugatilib, hamma testdan o'tilgach, kurs sahifasida PDF sertifikat olinadi.
            - Ism, rasm va parol "Profil" sahifasida o'zgartiriladi.
            - Sayt o'zbek, rus va ingliz tillarida ishlaydi, til yuqoridagi menyuda almashadi.
            TEXT;
    }

    private function facts(): string
    {
        $facts = AdvisorFact::query()->orderBy('id')->get()
            ->map(fn (AdvisorFact $fact) => "Savol: {$fact->translated('question')}\nJavob: {$fact->translated('answer')}");

        return $facts->isEmpty() ? '' : "# Administrator javoblari\n\n".$facts->implode("\n\n");
    }

    private function course(Course $course): string
    {
        $url = route('courses.show', $course);
        $this->links["K{$course->id}"] = ['title' => $course->translated('title'), 'url' => $url];
        $lines = [
            "## [K{$course->id}] {$course->translated('title')}",
            "Yo'nalish: {$course->category->translated('name')}. Daraja: {$course->level->toString()}. O'qituvchi: {$course->teacher->fullName()}.",
            'Darslar tartibi: '.($course->is_sequential ? 'ketma-ket ochiladi.' : 'istalgan tartibda.'),
            (string) $course->translated('summary'),
            Str::limit((string) $course->translated('description'), self::DESCRIPTION_CHARS),
            'Dastur:',
        ];

        foreach ($course->modules as $i => $module) {
            /** @var Module $module */
            $lines[] = ($i + 1)."-modul: {$module->translated('title')}";
            foreach ($module->lessons as $lesson) {
                // Yopiq dars o'rniga kurs sahifasi ochiladi, ochig'ining havolasi open() da almashadi.
                $this->links["D{$lesson->id}"] = ['title' => $lesson->translated('title'), 'url' => $url];
                $lines[] = "- [D{$lesson->id}] {$lesson->translated('title')}".($lesson->duration_minutes ? " ({$lesson->duration_minutes} daqiqa)" : '');
            }
            foreach ($module->quizzes as $quiz) {
                /** @var Quiz $quiz */
                $lines[] = "- Test: {$quiz->translated('title')} (savollar: {$quiz->questions_count}, o'tish bali: {$quiz->pass_percent}%, urinishlar: {$quiz->max_attempts})";
            }
        }

        return implode("\n", array_filter($lines, filled(...)));
    }

    /** Odam o'qiy oladigan matnlarni yig'adi va uning o'qishdagi holatini aytadi. @param Collection<int, Course> $published */
    private function open(Visitor $visitor, Collection $published): string
    {
        $archived = $visitor->learner
            ? Course::query()->where('status', CourseStatus::Archived)->whereRelation('enrollments', 'user_id', $visitor->learner->id)->orderBy('id')->get()
            : collect();
        $progress = [];

        foreach ($published->concat($archived) as $course) {
            $path = new CoursePath($course, $visitor->learner, (bool) $visitor->staff?->can('view', $course));
            $course->loadMissing(['books', 'modules.lessons.files']);

            if ($path->isLearning()) {
                $next = $path->next();
                $progress[] = "- [K{$course->id}] {$course->translated('title')}: {$path->percent()}% o'tilgan"
                    .($next ? ", navbatdagisi: {$next->translated('title')}" : '');
                $this->links["K{$course->id}"] ??= ['title' => $course->translated('title'), 'url' => route('courses.show', $course)];
            }
            foreach ($path->lessons()->filter($path->isOpen(...)) as $lesson) {
                $this->links["D{$lesson->id}"] = ['title' => $lesson->translated('title'), 'url' => $path->urlOf($lesson)];
                $this->lesson($lesson);
            }
            if ($path->canReadBooks()) {
                foreach ($course->books as $book) {
                    $this->addPages("K{$course->id}", "Kitob: {$book->translated('title')}", $book->path);
                }
            }
        }

        return $progress ? "# Savol berayotgan tinglovchining kurslari\n".implode("\n", $progress) : '';
    }

    private function lesson(Lesson $lesson): void
    {
        $title = $lesson->translated('title');
        $this->add("D{$lesson->id}", $title, (string) $lesson->translated('body'));

        foreach ($lesson->files as $file) {
            /** @var LessonFile $file */
            if ($file->isPdf()) {
                $this->addPages("D{$lesson->id}", "{$title}, fayl: {$file->translated('title')}", $file->path);
            }
        }
    }

    private function addPages(string $id, string $title, string $path): void
    {
        foreach (PdfText::pages($path) as $i => $text) {
            $this->add($id, "{$title}, ".($i + 1).'-bet', $text);
        }
    }

    private function add(string $id, string $title, string $text): void
    {
        foreach (mb_str_split(trim($text), self::PIECE_CHARS) as $piece) {
            if (trim($piece) !== '') {
                $this->pieces[] = ['id' => $id, 'title' => $title, 'text' => $piece];
            }
        }
    }

    /** @param  int|null  $room  Kichik model uchun bo'sh joy (belgi) */
    private function texts(string $question, ?int $room): string
    {
        $limit = min(self::PICKED_CHARS, $room ?? self::PICKED_CHARS);
        $size = fn (array $piece) => mb_strlen($piece['text']);
        $pieces = $this->pieces;

        if (array_sum(array_map($size, $pieces)) > ($room ?? self::MAX_CHARS)) {
            $scores = $this->scores($question);
            arsort($scores);
            $picked = [];
            $total = 0;
            foreach (array_keys($scores) as $i) {
                if ($scores[$i] <= 0 || ($total += $size($pieces[$i])) > $limit) {
                    break;
                }
                $picked[] = $i;
            }
            sort($picked);
            $pieces = array_map(fn (int $i) => $pieces[$i], $picked);
        }

        return $pieces === [] ? '' : "# Dars va kitob matnlari\n\n".implode("\n\n", array_map(
            fn (array $piece) => "## [{$piece['id']}] {$piece['title']}\n{$piece['text']}",
            $pieces,
        ));
    }

    /** Savoldagi kam uchraydigan so'zlar og'irroq. O'zbekcha qo'shimchalar uchun so'zning boshi solishtiriladi. @return array<int, float> */
    private function scores(string $question): array
    {
        $words = array_unique(array_map(
            fn (string $word) => mb_substr($word, 0, 5),
            array_filter(self::words($question), fn (string $word) => mb_strlen($word) > 2),
        ));
        $texts = array_map(fn (array $piece) => ' '.implode(' ', self::words("{$piece['title']} {$piece['text']}")), $this->pieces);
        $scores = array_fill(0, count($texts), 0.0);

        foreach ($words as $word) {
            $counts = array_map(fn (string $text) => substr_count($text, " {$word}"), $texts);
            $found = count(array_filter($counts));
            foreach ($counts as $i => $count) {
                $scores[$i] += $count ? log(1 + count($texts) / $found) * (1 + log($count)) : 0;
            }
        }

        return $scores;
    }

    /** @return list<string> */
    private static function words(string $text): array
    {
        $text = str_replace(["'", 'ʻ', 'ʼ', '‘', '’', '`'], '', mb_strtolower($text));

        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
