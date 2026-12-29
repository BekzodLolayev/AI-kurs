<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Dars, test yoki savolning ichidagi hamma narsasi bilan nusxasi. */
final class ContentCopy
{
    /** @var list<string> */
    private array $paths = [];

    public static function of(Model $item): Model
    {
        $copy = new self;

        try {
            return DB::transaction(fn () => match (true) {
                $item instanceof Lesson => $copy->lesson($item),
                $item instanceof Quiz => $copy->quiz($item),
                $item instanceof Question => $copy->question($item, $item->quiz_id),
                default => throw new RuntimeException('Bu yozuvdan nusxa olinmaydi.'),
            });
        } catch (Throwable $e) {
            Storage::disk(LessonFile::DISK)->delete($copy->paths);

            throw $e;
        }
    }

    private function lesson(Lesson $lesson): Lesson
    {
        $copy = $this->titled($lesson);

        foreach ($lesson->files as $file) {
            $path = LessonFile::DIRECTORY.'/'.Str::random(40).'.'.$file->extension();
            $this->paths[] = $path;

            if (! Storage::disk(LessonFile::DISK)->copy($file->path, $path)) {
                throw new RuntimeException('Fayldan nusxa olinmadi.');
            }

            $copy->files()->save($file->replicate()->fill(['path' => $path]));
        }

        return $copy;
    }

    private function quiz(Quiz $quiz): Quiz
    {
        $copy = $this->titled($quiz);
        $quiz->questions->each(fn (Question $question) => $this->question($question, $copy->id));

        return $copy;
    }

    private function question(Question $question, int $quizId): Question
    {
        $copy = $question->replicate();
        $copy->quiz_id = $quizId;
        $copy->save();
        $question->answers->each(fn ($answer) => $copy->answers()->save($answer->replicate()));

        return $copy;
    }

    /** Tartib raqami asl yozuvniki: id kattaroq bo'lgani uchun nusxa uning ostida chiqadi. */
    private function titled(Lesson|Quiz $item): Lesson|Quiz
    {
        $copy = $item->replicate();

        foreach ($item::languageSuffixes() as $code => $suffix) {
            if (filled($title = $item->getAttribute("title{$suffix}"))) {
                $copy->setAttribute("title{$suffix}", Str::limit($title, 235, '').' '.__('panel.builder.copy_suffix', locale: $code));
            }
        }

        $copy->save();

        return $copy;
    }
}
