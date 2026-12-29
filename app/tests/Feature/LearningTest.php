<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $learner;

    /** @var list<Lesson> */
    private array $lessons = [];

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->create(['is_sequential' => true]);
        $module = $this->course->modules()->create(['title' => 'Kirish']);
        foreach (['Bir', 'Ikki', 'Uch'] as $i => $title) {
            $this->lessons[] = $module->lessons()->create(['title' => $title, 'duration_minutes' => 5, 'position' => $i, 'is_preview' => $i === 0]);
        }
        $this->quiz = $module->quizzes()->create(['title' => 'Yakuniy', 'pass_percent' => 70, 'max_attempts' => 2, 'time_limit_minutes' => 10]);
        foreach ([[QuestionType::Single, [1, 0, 0]], [QuestionType::Multiple, [1, 1, 0]], [QuestionType::TrueFalse, [0, 1]]] as $i => [$type, $answers]) {
            $question = $this->quiz->questions()->create(['type' => $type, 'text' => "Savol {$i}", 'position' => $i]);
            foreach ($answers as $n => $correct) {
                $question->answers()->create(['text' => "Variant {$n}", 'is_correct' => (bool) $correct]);
            }
        }
        $this->learner = User::factory()->create();
    }

    private function lessonUrl(int $i): string
    {
        return "/kurslar/{$this->course->slug}/darslar/{$this->lessons[$i]->id}";
    }

    private function quizUrl(): string
    {
        return "/kurslar/{$this->course->slug}/testlar/{$this->quiz->id}";
    }

    private function enroll(): static
    {
        $this->actingAs($this->learner, 'web')->post("/kurslar/{$this->course->slug}/yozilish");

        return $this;
    }

    private function finishLessons(): void
    {
        foreach (array_keys($this->lessons) as $i) {
            $this->post($this->lessonUrl($i).'/tugatish');
        }
    }

    /** @return array<int, list<int>> */
    private function answers(int $right = 3): array
    {
        return $this->quiz->questions()->with('answers')->get()->values()->mapWithKeys(fn ($question, $i) => [
            $question->id => $question->answers->where('is_correct', $i < $right)->take($i < $right ? 9 : 1)->pluck('id')->values()->all(),
        ])->all();
    }

    private function startAttempt(): QuizAttempt
    {
        $this->post($this->quizUrl().'/boshlash');

        return QuizAttempt::latest('id')->firstOrFail();
    }

    // Yozilish

    public function test_guest_and_unverified_user_cannot_enroll(): void
    {
        $url = "/kurslar/{$this->course->slug}/yozilish";

        $this->post($url)->assertRedirect('/kirish');
        $this->actingAs(User::factory()->unverified()->create(), 'web')->post($url)->assertRedirect('/email-tasdiqlash');
        $this->assertSame(0, Enrollment::count());
    }

    public function test_learner_enrolls_once_and_sees_course_in_cabinet(): void
    {
        $this->enroll()->enroll();

        $this->assertSame(1, Enrollment::count());
        $this->get('/mening-kurslarim')->assertInertia(fn (Assert $page) => $page
            ->has('courses', 1)->where('courses.0.percent', 0)->where('courses.0.lessonsTotal', 3));
    }

    public function test_staff_cannot_enroll_or_study(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin, 'moonshine');

        $this->post("/kurslar/{$this->course->slug}/yozilish")->assertRedirect('/kirish');
        $this->get($this->lessonUrl(2))->assertOk()->assertInertia(fn (Assert $page) => $page->where('course.isManagerView', true));
        $this->post($this->lessonUrl(0).'/tugatish')->assertRedirect('/kirish');
        $this->assertSame(0, Enrollment::count());
    }

    public function test_only_published_course_accepts_enrollment_but_archived_stays_open(): void
    {
        $this->enroll();
        $this->course->forceFill(['status' => CourseStatus::Archived])->save();

        $this->get($this->lessonUrl(0))->assertOk();
        $this->actingAs(User::factory()->create(), 'web')->post("/kurslar/{$this->course->slug}/yozilish")->assertNotFound();
        $this->get($this->lessonUrl(0))->assertNotFound();
    }

    // Darslar

    public function test_guest_signs_in_before_seeing_courses(): void
    {
        $file = $this->lessons[0]->files()->create(['title' => 'Reja', 'path' => 'darslar/a.pdf']);
        $book = $this->course->books()->create(['title' => 'Darslik', 'path' => 'books/a.pdf']);
        $course = "/kurslar/{$this->course->slug}";

        $this->get('/')->assertOk();
        foreach (['/kurslar?q=ai', $course, $this->quizUrl(), $this->lessonUrl(0)] as $url) {
            $this->get($url)->assertRedirect('/kirish')->assertSessionHas('status', __('site.sign_in_first'));
        }
        foreach (["/dars-fayli/{$file->id}", "/dars-fayli/{$file->id}/oqish", "/kitoblar/{$book->id}"] as $url) {
            $this->get($url)->assertForbidden();
        }

        // Kirgach, oxirgi ochmoqchi bo'lgan sahifasiga qaytadi.
        $this->post('/kirish', ['email' => $this->learner->email, 'password' => 'password'])->assertRedirect($this->lessonUrl(0));
        $this->get($course)->assertOk();
    }

    public function test_only_preview_lesson_opens_before_enrolling(): void
    {
        $this->actingAs($this->learner, 'web');
        $this->get($this->lessonUrl(0))->assertOk();
        $this->get($this->lessonUrl(1))->assertRedirect("/kurslar/{$this->course->slug}");
        $this->get($this->quizUrl())->assertRedirect("/kurslar/{$this->course->slug}");
        $this->get("/kurslar/{$this->course->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('course.modules.0.lessons.1.url', null)->missing('course.modules.0.lessons.1.body'));
    }

    public function test_lessons_open_in_order_and_progress_is_kept(): void
    {
        $this->enroll();
        $this->get($this->lessonUrl(1))->assertRedirect($this->lessonUrl(0));
        $this->post($this->lessonUrl(2).'/tugatish')->assertRedirect($this->lessonUrl(0));

        $this->post($this->lessonUrl(0).'/tugatish');
        $this->post($this->lessonUrl(0).'/tugatish');
        $this->assertDatabaseCount('lesson_progress', 1);
        $this->get("/kurslar/{$this->course->slug}/davom")->assertRedirect($this->lessonUrl(1));
        $this->get($this->lessonUrl(1))->assertInertia(fn (Assert $page) => $page->where('course.percent', 33)->where('next', null));
        $this->get('/mening-kurslarim')->assertInertia(fn (Assert $page) => $page->where('courses.0.percent', 33));
    }

    public function test_free_order_course_opens_lessons_but_test_waits_for_its_module(): void
    {
        $this->course->forceFill(['is_sequential' => false])->save();
        $this->course->modules()->create(['title' => 'Ikkinchi', 'position' => 1])->lessons()->create(['title' => 'Boshqa modul']);
        $this->enroll();

        $this->post($this->lessonUrl(2).'/tugatish');
        $this->get($this->lessonUrl(2))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('next', null)->where('quiz.title', 'Yakuniy')->has('quiz.left', 2)->where('quiz.left.0.url', url($this->lessonUrl(0))));
        $this->get($this->quizUrl())->assertRedirect($this->lessonUrl(0))->assertSessionHas('status', __('site.quiz_locked'));
        $this->post($this->quizUrl().'/boshlash')->assertRedirect($this->lessonUrl(0));
        $this->assertSame(0, QuizAttempt::count());

        $this->finishLessons();
        $this->get($this->lessonUrl(2))->assertInertia(fn (Assert $page) => $page->where('quiz', null)->where('next.isQuiz', true));
        $this->get($this->quizUrl())->assertOk();
    }

    public function test_lesson_belongs_to_its_course(): void
    {
        $this->actingAs($this->learner, 'web');
        $other = Course::factory()->create();

        $this->get("/kurslar/{$other->slug}/darslar/{$this->lessons[0]->id}")->assertNotFound();
    }

    public function test_lesson_text_drops_html_and_unsafe_links(): void
    {
        $this->actingAs($this->learner, 'web');
        $this->lessons[0]->update(['body' => '**Qalin** <script>alert(1)</script> [x](javascript:alert(1))', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ?t=5']);

        $this->get($this->lessonUrl(0))->assertInertia(fn (Assert $page) => $page
            ->where('lesson.videoId', 'dQw4w9WgXcQ')
            ->where('lesson.html', fn (string $html) => str_contains($html, '<strong>Qalin</strong>') && ! str_contains($html, '<script') && ! str_contains($html, 'javascript:')));
    }

    public function test_files_follow_lesson_access(): void
    {
        $this->actingAs($this->learner, 'web');
        Storage::fake(LessonFile::DISK)->put('darslar/a.pdf', 'x');
        [$free, $closed] = array_map(fn (int $i) => $this->lessons[$i]->files()->create(['title' => 'Reja', 'path' => 'darslar/a.pdf']), [0, 1]);

        $this->get("/dars-fayli/{$free->id}")->assertOk()->assertDownload('Reja.pdf');
        $this->get("/dars-fayli/{$closed->id}")->assertForbidden();
        $this->enroll();
        $this->get("/dars-fayli/{$closed->id}")->assertForbidden();
        $this->post($this->lessonUrl(0).'/tugatish');
        $this->get("/dars-fayli/{$closed->id}")->assertOk();
    }

    public function test_pdf_and_video_files_open_inside_the_site(): void
    {
        $this->actingAs($this->learner, 'web');
        Storage::fake(LessonFile::DISK)->put('darslar/a.pdf', '0123456789');
        $pdf = $this->lessons[0]->files()->create(['title' => 'Reja', 'path' => 'darslar/a.pdf']);
        $word = $this->lessons[0]->files()->create(['title' => 'Jadval', 'path' => 'darslar/a.docx']);
        $video = $this->lessons[0]->files()->create(['title' => 'Video', 'path' => 'darslar/a.mp4']);
        Storage::disk(LessonFile::DISK)->put('darslar/a.mp4', '0123456789');
        $closed = $this->lessons[1]->files()->create(['title' => 'Reja', 'path' => 'darslar/a.pdf']);

        $this->get($this->lessonUrl(0))->assertInertia(fn (Assert $page) => $page
            ->where('lesson.files.0.readUrl', $pdf->link('lesson-files.read'))
            ->where('lesson.files.1.readUrl', null)
            ->where('lesson.files.0.videoUrl', null)
            ->where('lesson.files.2.videoUrl', $video->link('lesson-files.read')));
        $this->get("/dars-fayli/{$video->id}/oqish", ['Range' => 'bytes=2-4'])->assertStatus(206);
        $this->assertStringStartsWith('inline', $this->get("/dars-fayli/{$pdf->id}/oqish")->assertOk()->headers->get('Content-Disposition'));
        $this->get("/dars-fayli/{$word->id}/oqish")->assertNotFound();
        $this->get("/dars-fayli/{$closed->id}/oqish")->assertForbidden();
    }

    public function test_books_open_only_for_enrolled_learners(): void
    {
        $this->actingAs($this->learner, 'web');
        Storage::fake(Book::DISK)->put('books/a.pdf', '0123456789');
        $book = $this->course->books()->create(['title' => 'Darslik', 'title_ru' => 'Учебник', 'path' => 'books/a.pdf']);
        $course = "/kurslar/{$this->course->slug}";

        // Yozilmagan odam kitob borligini ko'radi, lekin ocholmaydi.
        $this->get($course)->assertInertia(fn (Assert $page) => $page->where('books.0.title', 'Darslik')->where('books.0.url', null));
        $this->get("/kitoblar/{$book->id}")->assertForbidden();

        $this->enroll();
        $this->get($course)->assertInertia(fn (Assert $page) => $page->where('books.0.url', $book->link('books.show')));
        $response = $this->get("/kitoblar/{$book->id}")->assertOk()->assertHeader('Accept-Ranges', 'bytes');
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));

        // Katta kitob qismlab yuklanadi.
        $part = $this->get("/kitoblar/{$book->id}", ['Range' => 'bytes=2-4'])->assertStatus(206);
        $this->assertSame('234', $part->streamedContent());

        Storage::disk(Book::DISK)->delete('books/a.pdf');
        $this->get("/kitoblar/{$book->id}")->assertNotFound();
    }

    // Testlar

    public function test_quiz_never_sends_correct_answers_before_submission(): void
    {
        $this->enroll()->finishLessons();
        $attempt = $this->startAttempt();

        $this->assertStringNotContainsStringIgnoringCase('correct', $this->get("/urinish/{$attempt->id}")->assertOk()->getContent());
        $this->assertStringNotContainsString('isCorrect', $this->get($this->quizUrl())->getContent());

        // O'tolmagan, lekin urinishi qolgan odamga ham javoblar ochilmaydi.
        $this->post("/urinish/{$attempt->id}", ['answers' => $this->answers(1)]);
        $this->assertStringNotContainsString('isCorrect', $this->get($this->quizUrl())->getContent());
    }

    public function test_score_best_attempt_and_course_completion(): void
    {
        $this->enroll()->finishLessons();
        $this->assertNull(Enrollment::sole()->completed_at);

        $first = $this->startAttempt();
        $this->post("/urinish/{$first->id}", ['answers' => $this->answers(2)]);
        $this->assertSame(66, $first->fresh()->score);
        $this->assertNull(Enrollment::sole()->completed_at);

        $second = $this->startAttempt();
        $this->post("/urinish/{$second->id}", ['answers' => $this->answers(3)]);
        $this->assertSame(100, $second->fresh()->score);
        $this->assertNotNull(Enrollment::sole()->completed_at);
        $this->get($this->quizUrl())->assertInertia(fn (Assert $page) => $page
            ->where('best', 100)->where('isPassed', true)->has('attempts', 2)->where('attemptsLeft', 0)->where('review.isRevealed', true));

        $this->post($this->quizUrl().'/boshlash')->assertRedirect($this->quizUrl());
        $this->assertSame(2, QuizAttempt::count());
    }

    public function test_extra_or_foreign_answers_do_not_help(): void
    {
        $this->enroll()->finishLessons();
        $attempt = $this->startAttempt();
        $all = $this->quiz->questions()->with('answers')->get()->mapWithKeys(fn ($q) => [$q->id => $q->answers->pluck('id')->reverse()->values()->all()])->all();

        $this->post("/urinish/{$attempt->id}", ['answers' => [...$all, 9999 => [1], 'x' => 'y']]);
        $this->assertLessThan(70, $attempt->fresh()->score);
    }

    public function test_double_start_keeps_one_attempt(): void
    {
        $this->enroll()->finishLessons();

        $this->assertTrue($this->startAttempt()->is($this->startAttempt()));
        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_timeout_submits_saved_answers_and_ignores_late_ones(): void
    {
        $this->enroll()->finishLessons();
        $attempt = $this->startAttempt();
        $this->putJson("/urinish/{$attempt->id}", ['answers' => $this->answers(2)])->assertNoContent();

        $this->travel(11)->minutes();
        $this->putJson("/urinish/{$attempt->id}", ['answers' => $this->answers(3)])->assertStatus(409);
        $this->post("/urinish/{$attempt->id}", ['answers' => $this->answers(3)])->assertRedirect($this->quizUrl());
        $this->assertSame(66, $attempt->fresh()->score);
    }

    public function test_abandoned_attempt_is_closed_by_scheduler(): void
    {
        $this->enroll()->finishLessons();
        $attempt = $this->startAttempt();
        $this->putJson("/urinish/{$attempt->id}", ['answers' => $this->answers(3)]);

        QuizAttempt::finishExpired();
        $this->assertNull($attempt->fresh()->finished_at);
        $this->travel(11)->minutes();
        QuizAttempt::finishExpired();
        $this->assertSame(100, $attempt->fresh()->score);
        $this->assertNotNull(Enrollment::sole()->completed_at);
    }

    public function test_attempt_is_private(): void
    {
        $this->enroll()->finishLessons();
        $attempt = $this->startAttempt();

        $this->actingAs(User::factory()->create(), 'web');
        $this->get("/urinish/{$attempt->id}")->assertNotFound();
        $this->post("/urinish/{$attempt->id}", ['answers' => []])->assertNotFound();
        $this->assertNull($attempt->fresh()->finished_at);
    }

    public function test_quiz_stays_closed_until_module_lessons_are_done(): void
    {
        $this->enroll();

        $this->post($this->quizUrl().'/boshlash')->assertRedirect($this->lessonUrl(0));
        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_quiz_without_questions_does_not_block_completion(): void
    {
        $this->quiz->questions()->get()->each->delete();
        $this->enroll()->finishLessons();

        $this->assertNotNull(Enrollment::sole()->completed_at);
    }

    // Sertifikat

    public function test_certificate_is_given_only_after_lessons_and_tests(): void
    {
        $url = "/kurslar/{$this->course->slug}/sertifikat";
        $this->get($url)->assertRedirect('/kirish');
        $this->enroll()->finishLessons();

        $this->get($url)->assertRedirect("/kurslar/{$this->course->slug}");
        $this->post($url)->assertRedirect("/kurslar/{$this->course->slug}");
        $this->get("{$url}/pdf")->assertNotFound();
        $this->assertDatabaseCount('certificates', 0);

        $attempt = $this->startAttempt();
        $this->post("/urinish/{$attempt->id}", ['answers' => $this->answers()]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('Learning/Certificate')->where('certificate', null)->where('name', $this->learner->fullName()));

        $this->post($url)->assertRedirect($url);
        $this->post($url)->assertRedirect($url);
        $certificate = Certificate::sole();
        $this->assertSame(100, $certificate->score);

        // Berilgan sertifikatdagi ism profil bilan birga o'zgarmaydi.
        $this->learner->update(['name' => 'Boshqa']);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('certificate.number', $certificate->number)->where('name', $certificate->name));

        $this->actingAs(User::factory()->create(), 'web');
        $this->get("{$url}/pdf")->assertNotFound();
        $this->get($url)->assertNotFound();
    }

    public function test_certificate_pdf_is_one_page_in_every_language(): void
    {
        $this->quiz->questions()->get()->each->delete();
        $this->enroll()->finishLessons();
        $this->post("/kurslar/{$this->course->slug}/sertifikat");

        foreach (['uz' => 'Gʻulomjon Oʻrinboyev', 'ru' => 'Ғуломжон Ўринбоев', 'en' => str_repeat('Juda uzun ism ', 20)] as $lang => $name) {
            Certificate::sole()->forceFill(['name' => $name])->save();
            $response = $this->withCookie('til', $lang)->get("/kurslar/{$this->course->slug}/sertifikat/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
            $this->assertStringContainsString('/Count 1', $response->getContent());
        }
    }
}
