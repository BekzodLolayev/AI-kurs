<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Answer;
use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\MoonShine\Resources\BookResource;
use App\MoonShine\Resources\CategoryResource;
use App\MoonShine\Resources\CourseResource;
use App\MoonShine\Resources\EnrollmentResource;
use App\MoonShine\Resources\GroupResource;
use App\MoonShine\Resources\LessonFileResource;
use App\MoonShine\Resources\LessonResource;
use App\MoonShine\Resources\ModuleResource;
use App\MoonShine\Resources\QuestionResource;
use App\MoonShine\Resources\QuizResource;
use App\MoonShine\Resources\UserResource;
use App\Support\Picture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $stranger;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->person(UserRole::Admin);
        $this->teacher = $this->person(UserRole::Teacher);
        $this->stranger = $this->person(UserRole::Teacher);
        $this->course = Course::factory()->create(['teacher_id' => $this->teacher->id, 'status' => CourseStatus::Draft, 'published_at' => null]);
    }

    private function person(UserRole $role, array $more = []): User
    {
        return User::factory()->create(['role' => $role, ...$more]);
    }

    private function module(?Course $course = null): Module
    {
        return ($course ?? $this->course)->modules()->create(['title' => 'Kirish']);
    }

    private function lesson(?Course $course = null): Lesson
    {
        return $this->module($course)->lessons()->create(['title' => 'Birinchi dars', 'duration_minutes' => 5]);
    }

    private function panel(User $user): static
    {
        // Har so'rovda holat noldan boshlansin.
        $this->app['auth']->forgetGuards();
        moonshine()->flushState();

        return $this->actingAs($user->fresh(), 'moonshine');
    }

    private function crud(string $method, string $resource, array $data = [], ?int $id = null): TestResponse
    {
        $url = app($resource)->getRoute($id ? ($method === 'DELETE' ? 'crud.destroy' : 'crud.update') : 'crud.store', $id);

        return $this->json($method, $url, $data);
    }

    private function method(string $resource, string $method, array $data): TestResponse
    {
        $resource = app($resource);
        $url = $resource->getRouter()->getEndpoints()->method($method, params: array_filter(['resourceItem' => $data['resourceItem'] ?? null]), page: $resource->getIndexPage(), resource: $resource);

        return $this->postJson($url, $data);
    }

    // Kirish

    #[DataProvider('logins')]
    public function test_only_active_staff_can_log_in(UserRole $role, bool $blocked, bool $allowed): void
    {
        $user = $this->person($role, ['blocked_at' => $blocked ? now() : null]);
        $response = $this->from('/admin/login')->post('/admin/authenticate', ['username' => $user->email, 'password' => 'password']);

        $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors(['username' => "Email yoki parol noto'g'ri."]);
        $this->assertSame($allowed, auth('moonshine')->check());
    }

    public static function logins(): array
    {
        return [
            'administrator' => [UserRole::Admin, false, true],
            "o'qituvchi" => [UserRole::Teacher, false, true],
            'metodist' => [UserRole::Methodist, false, true],
            'kurator' => [UserRole::Curator, false, true],
            'tinglovchi' => [UserRole::Learner, false, false],
            "bloklangan o'qituvchi" => [UserRole::Teacher, true, false],
        ];
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/admin/authenticate', ['username' => $this->admin->email, 'password' => 'xato'])->assertSessionHasErrors('username');
        $this->assertFalse(auth('moonshine')->check());
    }

    public function test_guest_is_sent_to_login_and_blocked_user_is_thrown_out(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->panel($this->teacher)->get('/admin')->assertOk();

        $this->teacher->forceFill(['blocked_at' => now()])->save();
        $this->panel($this->teacher)->get('/admin')->assertRedirect('/admin/login');
        $this->assertFalse(auth('moonshine')->check());
    }

    public function test_get_link_cannot_change_course_status(): void
    {
        $course = Course::factory()->create(['teacher_id' => $this->teacher->id, 'status' => CourseStatus::Review]);
        $resource = app(CourseResource::class);
        $url = $resource->getRouter()->getEndpoints()->method('approveCourse', params: ['resourceItem' => $course->id], page: $resource->getIndexPage(), resource: $resource);

        $this->panel($this->admin)->getJson($url)->assertStatus(405);
        $this->assertSame(CourseStatus::Review, $course->fresh()->status);
    }

    public function test_every_resource_enforces_its_policy(): void
    {
        foreach (moonshine()->getResources() as $resource) {
            $this->assertTrue($resource->isWithPolicy(), $resource::class);
        }
    }

    // Sahifalar

    public function test_every_page_opens_for_admin(): void
    {
        $lesson = $this->lesson();
        $quiz = $lesson->module->quizzes()->create(['title' => 'Test']);
        $quiz->questions()->create(['type' => 'single', 'text' => 'Savol?']);
        $this->enroll($this->person(UserRole::Learner), $this->course);

        $this->panel($this->admin)->get('/admin')->assertOk()->assertSee('Nashr qilingan kurslar');
        // Sayt panelni yopib qo'ymasdan, yangi oynada ochiladi.
        $this->assertMatchesRegularExpression('~<a\b(?=[^>]*target="_blank")[^>]*>(?:(?!</a>).)*Saytni ochish~s', $this->get('/admin')->getContent());

        foreach ([CourseResource::class, CategoryResource::class, UserResource::class, EnrollmentResource::class] as $resource) {
            $this->panel($this->admin)->get(app($resource)->getIndexPageUrl())->assertOk();
        }

        $items = [
            [CourseResource::class, $this->course->id],
            [UserResource::class, $this->teacher->id], [CategoryResource::class, $this->course->category_id],
            [CourseResource::class, null], [UserResource::class, null], [CategoryResource::class, null],
        ];

        foreach ($items as [$resource, $id]) {
            $this->panel($this->admin)->get(app($resource)->getFormPageUrl($id))->assertOk();
        }
    }

    // Kurs tarkibi bitta sahifada

    /** Oynadagi forma manzili, CourseBuilder'dagi kabi. */
    private function window(string $resource, ?int $id = null, array $params = []): string
    {
        return app($resource)->getFormPageUrl($id, [...$params, 'oyna' => 1, '_async_form' => 1], fragment: 'crud-form');
    }

    /** Oynadagi formaning o'zi ko'rsatgan manzilga saqlaydi. */
    private function submit(User $user, string $window, array $data): TestResponse
    {
        $html = $this->panel($user)->get($window)->assertOk()->getContent();
        $this->assertStringContainsString('fragment_updated:kurs-tarkibi', $html);
        $this->assertSame(1, preg_match('~<form[^>]*\saction="([^"]+)"~', $html, $match), $html);

        return $this->panel($user)->json(str_contains($html, 'value="PUT"') ? 'PUT' : 'POST', html_entity_decode($match[1]), $data);
    }

    public function test_course_page_shows_the_whole_content(): void
    {
        Storage::fake(LessonFile::DISK);
        $lesson = $this->lesson();
        $lesson->update(['video_url' => 'https://youtu.be/abcdefghijk', 'body' => '**Matn** <script>x</script>']);
        Storage::disk(LessonFile::DISK)->put('lesson-files/a.mp4', 'video');
        $file = $lesson->files()->create(['title' => 'Kirish videosi', 'path' => 'lesson-files/a.mp4']);
        $quiz = $lesson->module->quizzes()->create(['title' => 'Yakuniy test']);
        $quiz->questions()->create(['type' => 'single', 'text' => 'Savol <b>?'])->answers()->create(['text' => 'Javob', 'is_correct' => true]);
        $this->course->books()->create(['title' => 'Darslik', 'path' => 'yoq.pdf']);
        $url = app(CourseResource::class)->getFormPageUrl($this->course->id);

        foreach (['uz' => "Blok qo'shish", 'ru' => 'Добавить блок', 'en' => 'Add block'] as $locale => $label) {
            $this->panel($this->teacher)->followingRedirects()->get($url.'?_lang='.$locale)->assertOk()
                ->assertSee($label)
                ->assertSeeInOrder(['Kirish', 'Birinchi dars', 'https://youtu.be/abcdefghijk', 'Matn', 'Kirish videosi', 'Yakuniy test', 'Savol <b>?', 'Javob', 'Darslik'])
                ->assertSee($file->link('panel.lesson-files.show'))
                ->assertDontSee('<script>x', false)
                ->assertDontSee('panel.builder.');
        }

        $this->assertDenied($this->panel($this->stranger)->get($url));
    }

    public function test_content_pages_lead_to_the_course_page(): void
    {
        $lesson = $this->lesson();
        $quiz = $lesson->module->quizzes()->create(['title' => 'Test']);
        $course = app(CourseResource::class)->getFormPageUrl($this->course->id);

        foreach ([[ModuleResource::class, $lesson->module_id], [LessonResource::class, $lesson->id], [QuizResource::class, $quiz->id]] as [$resource, $id]) {
            $this->panel($this->teacher)->get(app($resource)->getFormPageUrl($id))->assertRedirect($course);
        }
        $this->panel($this->teacher)->get(app(LessonResource::class)->getFormPageUrl())->assertRedirect(app(CourseResource::class)->getIndexPageUrl());
    }

    public function test_video_lesson_is_created_in_one_step(): void
    {
        Storage::fake(LessonFile::DISK);
        $module = $this->module();
        $window = $this->window(LessonResource::class, params: ['module_id' => $module->id, 'qism' => 'video']);
        $data = fn (UploadedFile $file) => ['title' => 'Docker nima', 'title_ru' => 'Что такое Docker', 'duration_minutes' => 4, 'is_preview' => 0, 'fayl' => $file];

        $this->submit($this->teacher, $window, $data(UploadedFile::fake()->createWithContent('dars.pdf', "%PDF-1.4\n%%EOF")))->assertUnprocessable()->assertJsonValidationErrors('fayl');
        $this->submit($this->teacher, $window, $data(UploadedFile::fake()->create('katta.mp4', 101 * 1024, 'video/mp4')))->assertUnprocessable();
        $this->submit($this->teacher, $window, ['title' => 'Faylsiz', 'duration_minutes' => 1])->assertUnprocessable()->assertJsonValidationErrors('fayl');
        $this->submit($this->stranger, $window, $data(UploadedFile::fake()->create('dars.mp4', 30 * 1024, 'video/mp4')))->assertUnprocessable();
        $this->assertSame(0, Lesson::query()->count() + LessonFile::query()->count());
        $this->assertSame([], Storage::disk(LessonFile::DISK)->allFiles());

        $response = $this->submit($this->teacher, $window, $data(UploadedFile::fake()->create('dars.mp4', 30 * 1024, 'video/mp4')))->assertSuccessful();
        $this->assertEmpty($response->json('redirect'));
        $file = $module->lessons()->sole()->files()->sole();
        $this->assertSame(['Docker nima', 'Что такое Docker', true], [$file->title, $file->title_ru, $file->isVideo()]);
        Storage::disk(LessonFile::DISK)->assertExists($file->path);
    }

    public function test_each_window_changes_only_its_own_part(): void
    {
        $module = $this->module();
        $create = fn (string $part, array $data) => $this->submit($this->teacher, $this->window(LessonResource::class, params: ['module_id' => $module->id, 'qism' => $part]), ['title' => $part, 'duration_minutes' => 0, ...$data]);
        $create('youtube', [])->assertUnprocessable()->assertJsonValidationErrors('video_url');
        $create('youtube', ['video_url' => 'https://youtu.be/abcdefghijk'])->assertSuccessful();
        $create('matn', ['body' => 'Asl matn'])->assertSuccessful();
        [$video, $text] = $module->lessons()->get()->all();
        $edit = fn (Lesson $lesson, string $part, array $data) => $this->submit($this->teacher, $this->window(LessonResource::class, $lesson->id, ['qism' => $part]), $data)->assertSuccessful();

        $edit($video, 'matn', ['body' => 'Yangi matn', 'title' => 'Boshqa']);
        $edit($video, 'sozlama', ['title' => 'Yangi nom', 'duration_minutes' => 9, 'is_preview' => 1, 'body' => 'Buzildi']);
        $video->refresh();
        $this->assertSame(['Yangi nom', 'Yangi matn', 'abcdefghijk', 9, true], [$video->title, $video->body, $video->youtubeId(), $video->duration_minutes, $video->is_preview]);

        $this->panel($this->stranger)->method(LessonResource::class, 'clear', ['resourceItem' => $video->id, 'qism' => 'youtube']);
        $this->assertNotNull($video->fresh()->video_url);
        $this->panel($this->teacher)->method(LessonResource::class, 'clear', ['resourceItem' => $video->id, 'qism' => 'title'])->assertUnprocessable();
        $this->panel($this->teacher)->method(LessonResource::class, 'clear', ['resourceItem' => $video->id, 'qism' => 'youtube'])->assertOk();
        $this->assertNull($video->fresh()->video_url);
        $this->assertSame('Yangi matn', $video->fresh()->body);
        $this->assertSame('Asl matn', $text->fresh()->body);
    }

    public function test_module_file_quiz_question_and_book_are_added_from_the_course_page(): void
    {
        Storage::fake(LessonFile::DISK);
        $add = fn (string $resource, array $params, array $data) => $this->submit($this->teacher, $this->window($resource, params: $params), $data)->assertSuccessful();
        $pdf = fn () => UploadedFile::fake()->createWithContent('kitob.pdf', "%PDF-1.4\n%%EOF");

        $add(ModuleResource::class, ['course_id' => $this->course->id], ['title' => 'Bo\'lim']);
        $module = $this->course->modules()->sole();
        $add(LessonResource::class, ['module_id' => $module->id, 'qism' => 'pdf'], ['title' => 'PDF dars', 'duration_minutes' => 0, 'fayl' => $pdf()]);
        $lesson = $module->lessons()->sole();
        $add(LessonFileResource::class, ['lesson_id' => $lesson->id, 'qism' => 'video'], ['title' => 'Video', 'path' => UploadedFile::fake()->create('v.mp4', 10, 'video/mp4')]);
        $add(LessonFileResource::class, ['lesson_id' => $lesson->id], ['title' => 'Slayd', 'path' => $pdf()]);
        $add(QuizResource::class, ['module_id' => $module->id], ['title' => 'Test', 'pass_percent' => 70, 'max_attempts' => 3]);
        $add(QuestionResource::class, ['quiz_id' => $module->quizzes()->sole()->id], $this->questionData());
        $add(BookResource::class, ['course_id' => $this->course->id], ['title' => 'Kitob', 'path' => $pdf()]);

        $this->assertSame(['PDF dars', 'Video', 'Slayd'], $lesson->files()->pluck('title')->all());
        $this->assertSame(2, Question::query()->sole()->answers()->count());
        $this->assertSame(1, $this->course->books()->count());
    }

    public function test_file_is_replaced_from_its_edit_window(): void
    {
        Storage::fake(LessonFile::DISK);
        $disk = Storage::disk(LessonFile::DISK);
        $disk->put('lesson-files/eski.mp4', 'eski');
        $disk->put('books/eski.pdf', 'eski');
        $video = $this->lesson()->files()->create(['title' => 'Video', 'path' => 'lesson-files/eski.mp4']);
        $book = $this->course->books()->create(['title' => 'Kitob', 'path' => 'books/eski.pdf']);
        $pdf = fn () => UploadedFile::fake()->createWithContent('kitob.pdf', "%PDF-1.4\n%%EOF");
        $mp4 = fn (int $kilobytes) => UploadedFile::fake()->create('yangi.mp4', $kilobytes, 'video/mp4');
        $save = fn (LessonFile|Book $item, array $data) => $this->submit($this->teacher, $this->window($item instanceof Book ? BookResource::class : LessonFileResource::class, $item->id), ['title' => 'Yangi nom', ...$data]);

        // Fayl tanlanmasa, faqat nomi o'zgaradi. Noto'g'ri fayl eskisiga tegmaydi.
        $save($video, [])->assertSuccessful();
        $save($video, ['yangi_fayl' => $pdf()])->assertUnprocessable()->assertJsonValidationErrors('yangi_fayl');
        $save($video, ['yangi_fayl' => $mp4(101 * 1024)])->assertUnprocessable();
        $save($book, ['yangi_fayl' => $mp4(5)])->assertUnprocessable();
        $this->assertSame(['Yangi nom', 'lesson-files/eski.mp4'], [$video->fresh()->title, $video->fresh()->path]);
        $disk->assertExists(['lesson-files/eski.mp4', 'books/eski.pdf']);

        foreach ([[$video, $mp4(30 * 1024)], [$book, $pdf()]] as [$item, $file]) {
            [$old, $link] = [$item->path, $item->link('books.show')];
            $save($item, ['yangi_fayl' => $file])->assertSuccessful();
            $item->refresh();
            $disk->assertMissing($old)->assertExists($item->path);
            $this->assertNotSame($link, $item->link('books.show'));
            $this->assertSame($item->extension(), pathinfo($old, PATHINFO_EXTENSION));
        }

        $path = $video->path;
        $this->assertDenied($this->panel($this->stranger)->crud('PUT', LessonFileResource::class, ['title' => 'X', 'yangi_fayl' => $mp4(5)], $video->id));
        $this->assertSame($path, $video->fresh()->path);
    }

    public function test_copies_are_independent_and_need_permission(): void
    {
        Storage::fake(LessonFile::DISK);
        $lesson = $this->lesson();
        $next = $lesson->module->lessons()->create(['title' => 'Keyingi', 'position' => 2]);
        $lesson->update(['title_ru' => 'Урок', 'position' => 1]);
        Storage::disk(LessonFile::DISK)->put('lesson-files/a.pdf', 'asl');
        $lesson->files()->create(['title' => 'Fayl', 'path' => 'lesson-files/a.pdf']);
        $quiz = $lesson->module->quizzes()->create(['title' => 'Test']);
        $quiz->questions()->create(['type' => 'single', 'text' => 'Savol?'])->answers()->create(['text' => 'Javob', 'is_correct' => true]);

        $this->panel($this->stranger)->method(LessonResource::class, 'duplicate', ['resourceItem' => $lesson->id]);
        $this->assertSame(2, Lesson::query()->count());

        $this->panel($this->teacher)->method(LessonResource::class, 'duplicate', ['resourceItem' => $lesson->id])->assertOk();
        $this->panel($this->teacher)->method(QuizResource::class, 'duplicate', ['resourceItem' => $quiz->id])->assertOk();
        [$first, $copy, $last] = $lesson->module->lessons()->get()->all();
        $this->assertSame([$lesson->id, 'Birinchi dars (nusxa)', 'Урок (копия)', $next->id], [$first->id, $copy->title, $copy->title_ru, $last->id]);
        $this->assertTrue(Quiz::query()->latest('id')->first()->questions()->sole()->answers()->sole()->is_correct);

        $this->panel($this->teacher)->crud('DELETE', LessonResource::class, [], $lesson->id)->assertSuccessful();
        $this->assertSame('asl', Storage::disk(LessonFile::DISK)->get($copy->files()->sole()->path));

        // Fayli yo'q darsdan yarim nusxa qolmaydi.
        $copy->files()->sole()->update(['path' => 'lesson-files/yoq.pdf']);
        $count = Lesson::query()->count();
        $this->panel($this->teacher)->method(LessonResource::class, 'duplicate', ['resourceItem' => $copy->id])->assertStatus(500);
        $this->assertSame($count, Lesson::query()->count());
    }

    public function test_locked_course_cannot_be_changed_from_windows(): void
    {
        $lesson = $this->lesson();
        $this->course->forceFill(['status' => CourseStatus::Review])->save();

        $this->assertDenied($this->panel($this->teacher)->get($this->window(LessonResource::class, $lesson->id, ['qism' => 'sozlama'])));
        $this->panel($this->teacher)->method(LessonResource::class, 'duplicate', ['resourceItem' => $lesson->id])->assertForbidden();
        $this->panel($this->teacher)->method(LessonResource::class, 'clear', ['resourceItem' => $lesson->id, 'qism' => 'matn'])->assertForbidden();
        $this->assertSame(1, Lesson::query()->count());
    }

    public function test_teacher_sees_only_own_courses_and_no_admin_sections(): void
    {
        $foreign = Course::factory()->create(['teacher_id' => $this->stranger->id, 'title' => 'Begona kurs']);

        $this->panel($this->teacher)->get(app(CourseResource::class)->getIndexPageUrl())
            ->assertOk()->assertSee($this->course->title)->assertDontSee('Begona kurs')->assertDontSee('Foydalanuvchilar');

        $this->assertDenied($this->panel($this->teacher)->get(app(CourseResource::class)->getFormPageUrl($foreign->id)));
        $this->assertDenied($this->panel($this->teacher)->get(app(UserResource::class)->getIndexPageUrl()));
        $this->assertDenied($this->panel($this->teacher)->get(app(CategoryResource::class)->getIndexPageUrl()));
    }

    // Kurs yaratish va egalik

    public function test_teacher_creates_course_in_own_name_only(): void
    {
        $this->panel($this->teacher)->crud('POST', CourseResource::class, $this->courseData([
            'title' => "O'zbek tili asoslari",
            'teacher_id' => $this->stranger->id,
            'status' => 'published',
        ]))->assertSuccessful();

        $course = Course::query()->latest('id')->first();
        $this->assertSame("O'zbek tili asoslari", $course->title);
        $this->assertSame('ozbek-tili-asoslari', $course->slug);
        $this->assertSame($this->teacher->id, $course->teacher_id);
        $this->assertSame(CourseStatus::Draft, $course->status);
    }

    public function test_admin_can_assign_teacher_but_not_learner(): void
    {
        $this->panel($this->admin)->crud('POST', CourseResource::class, $this->courseData(['teacher_id' => $this->stranger->id]))->assertSuccessful();
        $this->assertSame($this->stranger->id, Course::query()->latest('id')->first()->teacher_id);

        $learner = $this->person(UserRole::Learner);
        $this->panel($this->admin)->crud('POST', CourseResource::class, $this->courseData(['teacher_id' => $learner->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('teacher_id');
    }

    public function test_foreign_course_content_cannot_be_changed(): void
    {
        $lesson = $this->lesson();
        $quiz = $lesson->module->quizzes()->create(['title' => 'Test']);
        $question = $quiz->questions()->create(['type' => 'single', 'text' => 'Savol?']);
        $changes = [
            [CourseResource::class, $this->course, $this->courseData()],
            [ModuleResource::class, $lesson->module, ['title' => 'Buzildi']],
            [LessonResource::class, $lesson, ['title' => 'Buzildi', 'duration_minutes' => 1]],
            [QuizResource::class, $quiz, ['title' => 'Buzildi', 'pass_percent' => 1, 'max_attempts' => 9]],
            [QuestionResource::class, $question, $this->questionData()],
        ];

        foreach ($changes as [$resource, $model, $data]) {
            $before = $model->fresh()->getAttributes();
            $this->assertDenied($this->panel($this->stranger)->crud('PUT', $resource, $data, $model->id));
            $this->assertDenied($this->panel($this->stranger)->crud('DELETE', $resource, [], $model->id));
            $this->assertSame($before, $model->fresh()?->getAttributes());
        }
    }

    public function test_content_cannot_be_added_to_or_moved_into_foreign_course(): void
    {
        $lesson = $this->lesson();
        $own = $this->lesson(Course::factory()->create(['teacher_id' => $this->stranger->id, 'status' => CourseStatus::Draft]));

        $this->panel($this->stranger)->crud('POST', ModuleResource::class, ['title' => 'Begona', 'course_id' => $this->course->id])->assertUnprocessable();
        $this->panel($this->stranger)->crud('POST', LessonResource::class, ['title' => 'Begona', 'duration_minutes' => 1, 'module_id' => $lesson->module_id])->assertUnprocessable();
        $this->panel($this->stranger)->crud('POST', LessonResource::class, ['title' => 'Otasiz', 'duration_minutes' => 1])->assertUnprocessable();

        $this->panel($this->stranger)->crud('PUT', LessonResource::class, ['title' => 'Yangi nom', 'duration_minutes' => 1, 'module_id' => $lesson->module_id], $own->id)->assertSuccessful();
        $this->assertSame('Yangi nom', $own->fresh()->title);
        $this->assertSame($own->module_id, $own->fresh()->module_id);
        $this->assertSame(2, Lesson::query()->count());
    }

    public function test_teacher_builds_module_lesson_and_quiz(): void
    {
        $this->panel($this->teacher)->crud('POST', ModuleResource::class, ['title' => 'Birinchi', 'course_id' => $this->course->id])->assertSuccessful();
        $this->panel($this->teacher)->crud('POST', ModuleResource::class, ['title' => 'Ikkinchi', 'course_id' => $this->course->id])->assertSuccessful();
        [$first, $second] = $this->course->modules()->get()->all();
        $this->assertSame(['Birinchi', 'Ikkinchi'], [$first->title, $second->title]);

        $this->panel($this->teacher)->crud('POST', LessonResource::class, ['module_id' => $first->id, 'title' => 'Dars', 'duration_minutes' => 7, 'is_preview' => 1, 'video_url' => 'https://youtu.be/abcdefghijk'])->assertSuccessful();
        $lesson = $first->lessons()->sole();
        $this->assertTrue($lesson->is_preview);

        $this->panel($this->teacher)->crud('PUT', LessonResource::class, ['title' => 'Dars', 'duration_minutes' => 7, 'is_preview' => 0, 'video_url' => '', 'body' => "# Sarlavha\n\nMatn <b>qalin</b>"], $lesson->id)->assertSuccessful();
        $this->assertSame("# Sarlavha\n\nMatn <b>qalin</b>", $lesson->fresh()->body);
        $this->assertFalse($lesson->fresh()->is_preview);
        $this->assertNull($lesson->fresh()->video_url);

        $this->panel($this->teacher)->crud('POST', QuizResource::class, ['module_id' => $first->id, 'title' => 'Test', 'pass_percent' => 70, 'max_attempts' => 3, 'time_limit_minutes' => ''])->assertSuccessful();
        $quiz = Quiz::query()->sole();
        $this->assertNull($quiz->time_limit_minutes);

        $this->panel($this->teacher)->crud('POST', QuestionResource::class, ['quiz_id' => $quiz->id, ...$this->questionData()])->assertSuccessful();
        $question = Question::query()->sole();
        $this->assertSame([true, false], $question->answers->pluck('is_correct')->all());

        // Bitta variant o'zgaradi, bittasi o'chadi, bittasi qo'shiladi.
        $kept = $question->answers[0];
        $this->panel($this->teacher)->crud('PUT', QuestionResource::class, $this->questionData(answers: [
            ['id' => $kept->id, 'text' => 'Yangilandi', 'is_correct' => 1],
            ['id' => '', 'text' => 'Yangi', 'is_correct' => 0],
        ]), $question->id)->assertSuccessful();
        $this->assertSame(['Yangilandi', 'Yangi'], $question->answers()->pluck('text')->all());
        $this->assertSame($kept->id, $question->answers()->first()->id);
    }

    public function test_every_content_form_saves_all_three_languages(): void
    {
        $lesson = $this->lesson();
        $quiz = $lesson->module->quizzes()->create(['title' => 'Test']);
        $file = $lesson->files()->create(['title' => 'Slaydlar', 'path' => 'x.pdf']);
        $book = $this->course->books()->create(['title' => 'Darslik', 'path' => 'x.pdf']);
        $group = Group::create(['course_id' => $this->course->id, 'name' => 'A', 'starts_at' => now()]);
        $all = fn (string $column) => [$column => 'uz matn', "{$column}_ru" => 'ru matn', "{$column}_en" => 'en matn'];
        $video = fn (string $id) => "https://youtu.be/{$id}";

        $forms = [
            [CourseResource::class, $this->course, $this->courseData([...$all('title'), ...$all('summary'), ...$all('description')])],
            [CategoryResource::class, $this->course->category, [...$all('name'), 'color' => 'nil', 'position' => 1]],
            [ModuleResource::class, $lesson->module, $all('title')],
            [LessonResource::class, $lesson, [...$all('title'), ...$all('body'), 'duration_minutes' => 1, 'video_url' => $video('aaaaaaaaaaa'), 'video_url_ru' => $video('bbbbbbbbbbb'), 'video_url_en' => '']],
            [LessonFileResource::class, $file, $all('title')],
            [BookResource::class, $book, $all('title')],
            [QuizResource::class, $quiz, [...$all('title'), 'pass_percent' => 70, 'max_attempts' => 3]],
            [GroupResource::class, $group, [...$all('name'), ...$all('schedule'), 'starts_at' => '2026-12-28']],
        ];

        foreach ($forms as [$resource, $model, $data]) {
            $this->panel($this->admin)->crud('PUT', $resource, $data, $model->id)->assertSuccessful();
            foreach (array_filter($data, fn (mixed $value) => is_string($value) && str_ends_with($value, 'matn')) as $column => $value) {
                $this->assertSame($value, $model->fresh()->{$column}, $resource.' '.$column);
            }
            foreach (['uz', 'ru', 'en'] as $locale) {
                app()->setLocale($locale);
                $this->assertSame("{$locale} matn", $model->fresh()->translated(isset($data['name']) ? 'name' : 'title'));
            }
        }

        app()->setLocale('ru');
        $this->assertSame('bbbbbbbbbbb', $lesson->fresh()->youtubeId());
        app()->setLocale('en');
        $this->assertSame('aaaaaaaaaaa', $lesson->fresh()->youtubeId());
        app()->setLocale('uz');

        $this->panel($this->admin)->crud('POST', QuestionResource::class, ['quiz_id' => $quiz->id, ...$this->questionData(answers: [
            ['id' => '', 'text' => "To'rt", 'text_ru' => 'Четыре', 'text_en' => 'Four', 'is_correct' => 1],
            ['id' => '', 'text' => 'Besh', 'text_ru' => '', 'text_en' => '', 'is_correct' => 0],
        ]), ...$all('text')])->assertSuccessful();
        $question = $quiz->questions()->sole();
        $this->assertSame(['ru matn', 'Четыре', 'Four'], [$question->text_ru, $question->answers[0]->text_ru, $question->answers[0]->text_en]);
        app()->setLocale('ru');
        $this->assertSame('Besh', $question->answers[1]->translated('text'));
    }

    public function test_only_the_uzbek_text_is_required_and_translations_keep_the_limits(): void
    {
        $this->panel($this->admin)->crud('POST', CourseResource::class, $this->courseData(['title' => '', 'title_ru' => 'Курс']))
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->panel($this->admin)->crud('POST', CourseResource::class, $this->courseData(['summary_ru' => str_repeat('а', 301)]))
            ->assertUnprocessable()->assertJsonValidationErrors(['summary_ru' => 'Qisqa tavsif (RU)']);
        $this->panel($this->admin)->crud('PUT', LessonResource::class, ['title' => 'Dars', 'duration_minutes' => 1, 'video_url_en' => 'https://example.com/x'], $this->lesson()->id)
            ->assertUnprocessable()->assertJsonValidationErrors(['video_url_en' => 'YouTube havolasi (EN)']);
    }

    public function test_answers_of_another_question_cannot_be_hijacked(): void
    {
        $foreign = $this->lesson()->module->quizzes()->create(['title' => 'Test'])->questions()->create(['type' => 'single', 'text' => 'Savol?']);
        $answer = $foreign->answers()->create(['text' => 'Asl', 'is_correct' => true]);
        $own = $this->lesson(Course::factory()->create(['teacher_id' => $this->stranger->id, 'status' => CourseStatus::Draft]))
            ->module->quizzes()->create(['title' => 'Test'])->questions()->create(['type' => 'single', 'text' => 'Savol?']);

        $this->panel($this->stranger)->crud('PUT', QuestionResource::class, $this->questionData(answers: [
            ['id' => $answer->id, 'text' => 'Buzildi', 'is_correct' => 1],
            ['id' => '', 'text' => 'Yangi', 'is_correct' => 0],
        ]), $own->id);

        $this->assertSame('Asl', $answer->fresh()->text);
        $this->assertSame($foreign->id, $answer->fresh()->question_id);
    }

    #[DataProvider('badQuestions')]
    public function test_question_needs_sensible_answers(string $type, array $correct): void
    {
        $quiz = $this->module()->quizzes()->create(['title' => 'Test']);
        $answers = array_map(fn (int $i, bool $ok) => ['id' => '', 'text' => "Variant {$i}", 'is_correct' => (int) $ok], array_keys($correct), $correct);

        $this->panel($this->teacher)->crud('POST', QuestionResource::class, ['quiz_id' => $quiz->id, ...$this->questionData($type, $answers)])
            ->assertUnprocessable()->assertJsonValidationErrors('answers');
        $this->assertSame(0, Question::query()->count() + Answer::query()->count());
    }

    public static function badQuestions(): array
    {
        return [
            'javobsiz' => ['single', []],
            'bitta variant' => ['single', [true]],
            "to'g'ri javob yo'q" => ['single', [false, false]],
            "ortiqcha to'g'ri javob" => ['single', [true, true]],
            "ko'p tanlovda bitta to'g'ri" => ['multiple', [true, false, false]],
            "ha yoki yo'qda uch variant" => ['true_false', [true, false, false]],
        ];
    }

    #[DataProvider('videos')]
    public function test_only_youtube_links_are_accepted(string $url, bool $valid): void
    {
        $response = $this->panel($this->teacher)->crud('POST', LessonResource::class, ['module_id' => $this->module()->id, 'title' => 'Dars', 'duration_minutes' => 1, 'video_url' => $url]);

        $valid ? $response->assertSuccessful() : $response->assertUnprocessable()->assertJsonValidationErrors('video_url');
    }

    public static function videos(): array
    {
        return [
            ['https://www.youtube.com/watch?v=abcdefghijk', true],
            ['https://www.youtube.com/watch?list=x&v=abcdefghijk&t=5s', true],
            ['https://youtu.be/abcdefghijk?si=xyz', true],
            ['https://example.com/watch?v=abcdefghijk', false],
            ['https://youtube.com.example.com/watch?v=abcdefghijk', false],
            ['javascript:alert(1)', false],
        ];
    }

    public function test_reordering_checks_owner_and_parent(): void
    {
        [$a, $b, $c] = [$this->module(), $this->module(), $this->module()];
        $foreign = $this->module(Course::factory()->create(['teacher_id' => $this->stranger->id]));

        $this->panel($this->teacher)->method(ModuleResource::class, 'reorder', ['data' => "{$c->id},{$a->id},{$b->id}"])->assertSuccessful();
        $this->assertSame([$c->id, $a->id, $b->id], $this->course->modules()->pluck('id')->all());

        $this->panel($this->stranger)->method(ModuleResource::class, 'reorder', ['data' => "{$a->id},{$b->id},{$c->id}"])->assertForbidden();
        $this->panel($this->teacher)->method(ModuleResource::class, 'reorder', ['data' => "{$foreign->id},{$a->id}"])->assertUnprocessable();
        $this->assertSame([$c->id, $a->id, $b->id], $this->course->modules()->pluck('id')->all());
    }

    // Kurs holatlari

    public function test_course_goes_through_review(): void
    {
        $this->panel($this->teacher)->method(CourseResource::class, 'submitCourse', ['resourceItem' => $this->course->id])->assertUnprocessable();
        $this->lesson();
        $this->panel($this->teacher)->method(CourseResource::class, 'submitCourse', ['resourceItem' => $this->course->id])->assertSuccessful();
        $this->assertStatus(CourseStatus::Review);

        // Tekshiruv paytida o'qituvchi o'zgartira olmaydi va o'zi tasdiqlay olmaydi.
        $this->assertDenied($this->panel($this->teacher)->crud('PUT', CourseResource::class, $this->courseData(), $this->course->id));
        $this->panel($this->teacher)->crud('POST', ModuleResource::class, ['title' => 'Yashirin', 'course_id' => $this->course->id])->assertUnprocessable();
        $this->panel($this->teacher)->method(CourseResource::class, 'approveCourse', ['resourceItem' => $this->course->id])->assertForbidden();
        $this->assertStatus(CourseStatus::Review);

        $this->panel($this->admin)->method(CourseResource::class, 'returnCourse', ['resourceItem' => $this->course->id])->assertUnprocessable();
        $this->panel($this->admin)->method(CourseResource::class, 'returnCourse', ['resourceItem' => $this->course->id, 'note' => 'Tavsifni <b>kengaytiring</b>'])->assertSuccessful();
        $this->assertStatus(CourseStatus::Draft);
        $this->panel($this->teacher)->get(app(CourseResource::class)->getFormPageUrl($this->course->id))
            ->assertOk()->assertSee('Tavsifni &lt;b&gt;kengaytiring', false)->assertDontSee('<b>kengaytiring', false);

        $this->panel($this->teacher)->method(CourseResource::class, 'submitCourse', ['resourceItem' => $this->course->id])->assertSuccessful();
        $this->panel($this->admin)->method(CourseResource::class, 'approveCourse', ['resourceItem' => $this->course->id])->assertSuccessful();
        $this->assertStatus(CourseStatus::Published);
        $this->assertNotNull($this->course->fresh()->published_at);
        $this->assertNull($this->course->fresh()->review_note);

        $this->panel($this->teacher)->method(CourseResource::class, 'archiveCourse', ['resourceItem' => $this->course->id])->assertForbidden();
        $this->panel($this->admin)->method(CourseResource::class, 'archiveCourse', ['resourceItem' => $this->course->id])->assertSuccessful();
        $this->assertStatus(CourseStatus::Archived);
        $this->panel($this->admin)->method(CourseResource::class, 'restoreCourse', ['resourceItem' => $this->course->id])->assertSuccessful();
        $this->assertStatus(CourseStatus::Draft);
    }

    public function test_teacher_can_withdraw_but_stranger_cannot(): void
    {
        $this->course->forceFill(['status' => CourseStatus::Review])->save();

        $this->assertDenied($this->panel($this->stranger)->method(CourseResource::class, 'withdrawCourse', ['resourceItem' => $this->course->id]));
        $this->assertStatus(CourseStatus::Review);
        $this->panel($this->teacher)->method(CourseResource::class, 'withdrawCourse', ['resourceItem' => $this->course->id])->assertSuccessful();
        $this->assertStatus(CourseStatus::Draft);
    }

    public function test_course_with_learners_or_live_course_is_not_deleted(): void
    {
        $this->enroll($this->person(UserRole::Learner), $this->course);
        $this->assertDenied($this->panel($this->admin)->crud('DELETE', CourseResource::class, [], $this->course->id));

        Enrollment::query()->delete();
        $this->course->forceFill(['status' => CourseStatus::Published])->save();
        $this->assertDenied($this->panel($this->admin)->crud('DELETE', CourseResource::class, [], $this->course->id));

        $this->course->forceFill(['status' => CourseStatus::Draft])->save();
        $this->assertDenied($this->panel($this->admin)->json('DELETE', app(CourseResource::class)->getRoute('crud.massDelete'), ['ids' => [$this->course->id]]));
        $this->assertModelExists($this->course);
        $this->panel($this->teacher)->crud('DELETE', CourseResource::class, [], $this->course->id)->assertSuccessful();
        $this->assertModelMissing($this->course);
    }

    public function test_draft_preview_is_only_for_its_managers(): void
    {
        $url = "/kurslar/{$this->course->slug}";

        $this->get($url)->assertRedirect('/kirish');
        $this->assertDenied($this->panel($this->stranger)->get($url));
        $this->panel($this->teacher)->get($url)->assertOk();
        $this->panel($this->admin)->get($url)->assertOk();
    }

    // Fayllar

    public function test_lesson_file_is_private_and_removed_with_course(): void
    {
        Storage::fake(LessonFile::DISK);
        $lesson = $this->lesson();
        $upload = fn (UploadedFile $file) => $this->panel($this->teacher)->crud('POST', LessonFileResource::class, ['lesson_id' => $lesson->id, 'title' => 'Slaydlar', 'path' => $file]);

        $upload(UploadedFile::fake()->create('zararli.php', 5, 'text/x-php'))->assertUnprocessable();
        $upload(UploadedFile::fake()->create('katta.pdf', 21 * 1024, 'application/pdf'))->assertUnprocessable();
        $upload(UploadedFile::fake()->create('katta.mp4', 101 * 1024, 'video/mp4'))->assertUnprocessable();
        $upload(UploadedFile::fake()->create('video.mp4', 21 * 1024, 'video/mp4'))->assertSuccessful();
        LessonFile::query()->sole()->delete();
        $upload(UploadedFile::fake()->createWithContent('dars.pdf', "%PDF-1.4\n%%EOF"))->assertSuccessful();

        $file = LessonFile::query()->sole();
        Storage::disk(LessonFile::DISK)->assertExists($file->path);

        $url = route('panel.lesson-files.show', $file);
        $this->panel($this->teacher)->get($url)->assertOk()->assertDownload('Slaydlar.pdf');
        $this->panel($this->stranger)->get($url)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get($url)->assertRedirect('/admin/login');

        $this->panel($this->teacher)->crud('DELETE', CourseResource::class, [], $this->course->id)->assertSuccessful();
        Storage::disk(LessonFile::DISK)->assertMissing($file->path);
    }

    public function test_course_book_is_uploaded_by_its_teacher_and_removed_with_course(): void
    {
        Storage::fake(Book::DISK);
        $upload = fn (User $user, UploadedFile $file) => $this->panel($user)->crud('POST', BookResource::class, ['course_id' => $this->course->id, 'title' => 'Darslik', 'path' => $file]);
        $pdf = fn () => UploadedFile::fake()->createWithContent('kitob.pdf', "%PDF-1.4\n%%EOF");

        $upload($this->teacher, UploadedFile::fake()->create('kitob.docx', 5))->assertUnprocessable();
        $upload($this->teacher, UploadedFile::fake()->create('katta.pdf', 101 * 1024, 'application/pdf'))->assertUnprocessable();
        $upload($this->stranger, $pdf())->assertUnprocessable();
        $this->assertDatabaseEmpty('books');
        $upload($this->teacher, $pdf())->assertSuccessful();

        $book = Book::query()->sole();
        Storage::disk(Book::DISK)->assertExists($book->path);
        $this->panel($this->teacher)->get(app(CourseResource::class)->getFormPageUrl($this->course->id))->assertOk()->assertSee('Darslik');
        $this->panel($this->teacher)->get("/kitoblar/{$book->id}")->assertOk();
        $this->panel($this->stranger)->get("/kitoblar/{$book->id}")->assertNotFound();

        $this->panel($this->teacher)->crud('DELETE', CourseResource::class, [], $this->course->id)->assertSuccessful();
        Storage::disk(Book::DISK)->assertMissing($book->path);
    }

    // Rasmlar

    public function test_course_cover_is_uploaded_replaced_removed_and_deleted_with_course(): void
    {
        Storage::fake(Picture::DISK);
        $disk = Storage::disk(Picture::DISK);
        $data = ['title' => 'Kurs', 'summary' => 'Qisqa', 'description' => 'Tavsif', 'category_id' => $this->course->category_id, 'level' => 'beginner', 'is_sequential' => 1];
        $save = fn (User $user, array $more) => $this->panel($user)->crud('PUT', CourseResource::class, [...$data, ...$more], $this->course->id);
        $cover = fn () => $this->course->fresh()->cover_path;

        foreach ([UploadedFile::fake()->create('rasm.svg', 5, 'image/svg+xml'), UploadedFile::fake()->create('rasm.php', 5, 'text/x-php'), UploadedFile::fake()->image('katta.jpg')->size(11 * 1024)] as $bad) {
            $save($this->teacher, ['cover_path' => $bad])->assertUnprocessable();
        }
        $this->assertDenied($save($this->stranger, ['cover_path' => UploadedFile::fake()->image('a.jpg')]));
        $this->assertNull($cover());

        $save($this->teacher, ['cover_path' => UploadedFile::fake()->image('a.jpg', 2000, 1000)])->assertSuccessful();
        $first = $cover();
        $this->assertStringEndsWith('.webp', $first);
        $this->assertSame([1280, 640], array_slice(getimagesize($disk->path($first)), 0, 2));
        $this->assertSame([$first], $disk->allFiles());

        // Rasmga tegilmasa, u joyida qoladi.
        $save($this->teacher, ['hidden_cover_path' => $first])->assertSuccessful();
        $this->assertSame($first, $cover());

        $save($this->teacher, ['hidden_cover_path' => $first, 'cover_path' => UploadedFile::fake()->image('b.png', 300, 200)])->assertSuccessful();
        $this->assertNotSame($first, $cover());
        $this->assertSame([$cover()], $disk->allFiles());

        $save($this->teacher, [])->assertSuccessful();
        $this->assertNull($cover());
        $this->assertSame([], $disk->allFiles());

        $save($this->teacher, ['cover_path' => UploadedFile::fake()->image('c.jpg')])->assertSuccessful();
        $this->panel($this->teacher)->crud('DELETE', CourseResource::class, [], $this->course->id)->assertSuccessful();
        $this->assertSame([], $disk->allFiles());
    }

    // Foydalanuvchilar va yo'nalishlar

    public function test_admin_manages_users_but_cannot_lock_self_out(): void
    {
        $data = ['name' => 'Yangi', 'surname' => '', 'email' => 'Yangi@Example.com', 'role' => 'teacher', 'password' => 'maxfiy-parol', 'password_confirmation' => 'maxfiy-parol'];
        $this->panel($this->admin)->crud('POST', UserResource::class, $data)->assertSuccessful();
        $user = User::query()->where('email', 'yangi@example.com')->sole();
        $this->assertSame(UserRole::Teacher, $user->role);
        $this->assertTrue(password_verify('maxfiy-parol', $user->password));

        // Parol bo'sh qolsa, eskisi saqlanadi.
        $this->panel($this->admin)->crud('PUT', UserResource::class, [...$data, 'role' => 'learner', 'password' => '', 'password_confirmation' => ''], $user->id)->assertSuccessful();
        $this->assertSame(UserRole::Learner, $user->fresh()->role);
        $this->assertTrue(password_verify('maxfiy-parol', $user->fresh()->password));

        $this->panel($this->admin)->crud('PUT', UserResource::class, ['name' => 'Bosh', 'email' => $this->admin->email, 'role' => 'learner'], $this->admin->id)->assertSuccessful();
        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);
        $this->panel($this->admin)->method(UserResource::class, 'toggleBlock', ['resourceItem' => $this->admin->id])->assertForbidden();
        $this->assertFalse($this->admin->fresh()->isBlocked());

        $this->panel($this->admin)->method(UserResource::class, 'toggleBlock', ['resourceItem' => $this->teacher->id])->assertSuccessful();
        $this->assertTrue($this->teacher->fresh()->isBlocked());
        $this->panel($this->admin)->method(UserResource::class, 'toggleBlock', ['resourceItem' => $this->teacher->id])->assertSuccessful();
        $this->assertFalse($this->teacher->fresh()->isBlocked());
    }

    public function test_teacher_cannot_touch_users_or_categories(): void
    {
        $this->assertDenied($this->panel($this->teacher)->crud('PUT', UserResource::class, ['name' => 'X', 'email' => $this->teacher->email, 'role' => 'admin'], $this->teacher->id));
        $this->assertDenied($this->panel($this->teacher)->method(UserResource::class, 'toggleBlock', ['resourceItem' => $this->admin->id]));
        $this->assertDenied($this->panel($this->teacher)->crud('POST', CategoryResource::class, ['name' => 'X', 'color' => 'nil', 'position' => 0]));

        $this->panel($this->teacher)->postJson('/admin/profile', ['name' => 'Yangi ism', 'email' => $this->teacher->email, 'role' => 'admin'])->assertRedirect();
        $this->assertSame(['Yangi ism', UserRole::Teacher], [$this->teacher->fresh()->name, $this->teacher->fresh()->role]);
        $this->assertFalse($this->admin->fresh()->isBlocked());
    }

    public function test_admin_manages_categories(): void
    {
        $this->panel($this->admin)->crud('POST', CategoryResource::class, ['name' => 'Tibbiyot', 'color' => 'pista', 'position' => 5])->assertSuccessful();
        $category = Category::query()->where('slug', 'tibbiyot')->sole();

        $this->panel($this->admin)->crud('POST', CategoryResource::class, ['name' => 'Rangsiz', 'color' => 'qora', 'position' => 5])->assertUnprocessable();
        $this->assertDenied($this->panel($this->admin)->crud('DELETE', CategoryResource::class, [], $this->course->category_id));
        $this->panel($this->admin)->crud('DELETE', CategoryResource::class, [], $category->id)->assertSuccessful();
        $this->assertModelMissing($category);
    }

    // Natijalar

    public function test_results_show_progress_and_best_scores(): void
    {
        $learner = $this->person(UserRole::Learner, ['name' => 'Laylo']);
        $done = $this->lesson();
        $this->lesson();
        [$one, $two] = [$done->module->quizzes()->create(['title' => 'A']), $done->module->quizzes()->create(['title' => 'B'])];
        $this->enroll($learner, $this->course);
        DB::table('lesson_progress')->insert(['user_id' => $learner->id, 'lesson_id' => $done->id, 'completed_at' => now()]);

        foreach ([[$one, 40], [$one, 90], [$two, 60]] as [$quiz, $score]) {
            DB::table('quiz_attempts')->insert(['user_id' => $learner->id, 'quiz_id' => $quiz->id, 'score' => $score, 'started_at' => now(), 'finished_at' => now()]);
        }

        $row = Enrollment::query()->withResults()->sole();
        $this->assertSame([50, 75], [$row->progressPercent(), (int) $row->quiz_score]);

        $url = app(EnrollmentResource::class)->getIndexPageUrl();
        $this->panel($this->teacher)->get($url)->assertOk()->assertSee('Laylo')->assertSee('50% (1/2)')->assertSee('75%');
        $this->panel($this->stranger)->get($url)->assertOk()->assertDontSee('Laylo');
    }

    public function test_admin_command_creates_admin(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Ism', 'Bosh')
            ->expectsQuestion('Familiya', '')
            ->expectsQuestion('Email', 'bosh@example.com')
            ->expectsQuestion('Parol (kamida 8 belgi)', 'juda-maxfiy')
            ->expectsQuestion('Parolni takrorlang', 'juda-maxfiy')
            ->assertSuccessful();

        $this->assertTrue(User::query()->where('email', 'bosh@example.com')->sole()->isAdmin());
    }

    private function assertStatus(CourseStatus $status): void
    {
        $this->assertSame($status, $this->course->fresh()->status);
    }

    private function assertDenied(TestResponse $response): void
    {
        $this->assertContains($response->getStatusCode(), [403, 404], "Kutilgan 403 yoki 404, keldi: {$response->getStatusCode()}");
    }

    private function enroll(User $user, Course $course): void
    {
        (new Enrollment)->forceFill(['user_id' => $user->id, 'course_id' => $course->id])->save();
    }

    private function courseData(array $more = []): array
    {
        return ['title' => 'Yangi kurs', 'category_id' => $this->course->category_id, 'level' => 'beginner', 'summary' => 'Qisqa', 'description' => "To'liq", 'is_sequential' => 1, 'teacher_id' => $this->teacher->id, ...$more];
    }

    private function questionData(string $type = 'single', ?array $answers = null): array
    {
        return ['type' => $type, 'text' => '2 + 2 = ?', 'answers' => $answers ?? [
            ['id' => '', 'text' => '4', 'is_correct' => 1],
            ['id' => '', 'text' => '5', 'is_correct' => 0],
        ]];
    }

    public function test_admin_confirms_learner_email_and_new_accounts_are_confirmed(): void
    {
        $learner = User::factory()->unverified()->create();

        $this->panel($this->teacher)->method(UserResource::class, 'verifyEmail', ['resourceItem' => $learner->id]);
        $this->assertFalse($learner->fresh()->hasVerifiedEmail());
        $this->panel($this->admin)->method(UserResource::class, 'verifyEmail', ['resourceItem' => $learner->id])->assertOk();
        $this->assertTrue($learner->fresh()->hasVerifiedEmail());

        $this->panel($this->admin)->crud('POST', UserResource::class, [
            'name' => 'Yangi', 'surname' => 'Odam', 'email' => 'yangi@example.com', 'role' => 'learner',
            'password' => 'maxfiy-soz', 'password_confirmation' => 'maxfiy-soz',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(User::where('email', 'yangi@example.com')->sole()->hasVerifiedEmail());
    }
}
