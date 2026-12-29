<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\User;
use App\MoonShine\Resources\CategoryResource;
use App\MoonShine\Resources\CourseResource;
use App\MoonShine\Resources\EnrollmentResource;
use App\MoonShine\Resources\GroupResource;
use App\MoonShine\Resources\ModuleResource;
use App\MoonShine\Resources\UserResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Metodist, kurator va guruhlar. */
class GroupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $methodist;

    private User $curator;

    private Course $course;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->admin, $this->teacher, $this->methodist, $this->curator] = array_map(
            $this->person(...),
            [UserRole::Admin, UserRole::Teacher, UserRole::Methodist, UserRole::Curator],
        );
        $this->course = Course::factory()->create(['teacher_id' => $this->teacher->id, 'title' => 'Asosiy kurs']);
        $this->group = $this->group($this->course, $this->curator, 'Yanvar oqimi');
    }

    private function person(UserRole $role, array $more = []): User
    {
        return User::factory()->create(['role' => $role, ...$more]);
    }

    private function group(Course $course, ?User $curator, string $name): Group
    {
        return $course->groups()->create(['name' => $name, 'curator_id' => $curator?->id, 'starts_at' => '2027-01-11', 'schedule' => 'Dushanba, 19:00']);
    }

    private function learner(string $name, ?Group $group, array $enrollment = []): User
    {
        $user = $this->person(UserRole::Learner, ['name' => $name]);
        (new Enrollment)->forceFill(['user_id' => $user->id, 'course_id' => ($group?->course ?? $this->course)->id, 'group_id' => $group?->id, ...$enrollment])->save();

        return $user;
    }

    private function panel(User $user): static
    {
        $this->app['auth']->forgetGuards();
        moonshine()->flushState();

        return $this->actingAs($user->fresh(), 'moonshine');
    }

    private function asyncMethod(string $resource, string $method, array $data): TestResponse
    {
        $resource = app($resource);

        return $this->postJson($resource->getRouter()->getEndpoints()->method($method, params: ['resourceItem' => $data['resourceItem']], page: $resource->getIndexPage(), resource: $resource), $data);
    }

    private function crud(string $method, string $resource, array $data = [], ?int $id = null): TestResponse
    {
        return $this->json($method, app($resource)->getRoute($id ? ($method === 'DELETE' ? 'crud.destroy' : 'crud.update') : 'crud.store', $id), $data);
    }

    private function denied(TestResponse $response): void
    {
        $this->assertContains($response->getStatusCode(), [403, 404], "Kutilgan 403 yoki 404, keldi: {$response->getStatusCode()}");
    }

    // Metodist

    public function test_methodist_reviews_courses_but_does_not_edit_them(): void
    {
        $this->course->forceFill(['status' => CourseStatus::Review])->save();
        $id = ['resourceItem' => $this->course->id];

        $this->panel($this->methodist)->get('/admin')->assertOk()->assertSee('Tekshiruvni kutmoqda');
        $this->panel($this->methodist)->get(app(CourseResource::class)->getIndexPageUrl())
            ->assertOk()->assertSee('Asosiy kurs')->assertSee('title="Tasdiqlash va nashr qilish"', false)->assertDontSee('Foydalanuvchilar')->assertDontSee('Guruhlar');

        $this->denied($this->panel($this->methodist)->get(app(CourseResource::class)->getFormPageUrl($this->course->id)));
        $this->denied($this->panel($this->methodist)->crud('POST', CourseResource::class, ['title' => 'X']));
        $this->denied($this->panel($this->methodist)->crud('DELETE', CourseResource::class, [], $this->course->id));
        $this->denied($this->panel($this->methodist)->crud('POST', ModuleResource::class, ['title' => 'X', 'course_id' => $this->course->id]));

        $this->panel($this->methodist)->asyncMethod(CourseResource::class, 'returnCourse', [...$id, 'note' => 'Tuzating'])->assertSuccessful();
        $this->assertSame([CourseStatus::Draft, 'Tuzating'], [$this->course->fresh()->status, $this->course->fresh()->review_note]);

        $this->course->fresh()->forceFill(['status' => CourseStatus::Review])->save();
        foreach (['approveCourse' => CourseStatus::Published, 'archiveCourse' => CourseStatus::Archived, 'restoreCourse' => CourseStatus::Draft] as $method => $status) {
            $this->panel($this->methodist)->asyncMethod(CourseResource::class, $method, $id)->assertSuccessful();
            $this->assertSame($status, $this->course->fresh()->status);
        }
    }

    public function test_methodist_cannot_open_people_sections(): void
    {
        foreach ([UserResource::class, CategoryResource::class, GroupResource::class, EnrollmentResource::class] as $resource) {
            $this->denied($this->panel($this->methodist)->get(app($resource)->getIndexPageUrl()));
        }
    }

    public function test_only_staff_see_answer_key_of_quiz(): void
    {
        $this->course->forceFill(['status' => CourseStatus::Review])->save();
        $quiz = $this->course->modules()->create(['title' => 'M'])->quizzes()->create(['title' => 'Test']);
        $quiz->questions()->create(['type' => 'single', 'text' => 'Savol?'])->answers()->create(['text' => 'Ha', 'is_correct' => true]);
        $url = "/kurslar/{$this->course->slug}/testlar/{$quiz->id}";

        $this->panel($this->methodist)->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('answerKey.0.answers.0.isCorrect', true));

        $this->course->forceFill(['status' => CourseStatus::Published])->save();
        $learner = $this->learner('Laylo', null);
        $this->app['auth']->forgetGuards();
        $this->flushSession()->actingAs($learner, 'web')->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('answerKey', null));
    }

    // Kurator

    public function test_curator_sees_only_own_group(): void
    {
        $other = $this->group($this->course, $this->person(UserRole::Curator), 'Fevral oqimi');
        $this->learner('Laylo', $this->group);
        $this->learner('Botir', $other);
        $this->learner('Guruhsiz', null);

        $this->panel($this->curator)->get('/admin')->assertOk()->assertSee('Bir haftadan beri kirmaganlar');
        $this->panel($this->curator)->get(app(GroupResource::class)->getIndexPageUrl())->assertOk()->assertSee('Yanvar oqimi')->assertDontSee('Fevral oqimi');
        $this->panel($this->curator)->get(app(EnrollmentResource::class)->getIndexPageUrl())
            ->assertOk()->assertSee('Laylo')->assertDontSee('Botir')->assertDontSee('Guruhsiz')->assertDontSee('Fevral oqimi');
        $this->panel($this->curator)->get(app(EnrollmentResource::class)->getIndexPageUrl(['filter' => ['group_id' => $other->id]]))->assertOk()->assertDontSee('Botir');

        foreach ([UserResource::class, CategoryResource::class, CourseResource::class] as $resource) {
            $this->denied($this->panel($this->curator)->get(app($resource)->getIndexPageUrl()));
        }
    }

    public function test_curator_and_teacher_cannot_change_groups(): void
    {
        $learner = $this->learner('Laylo', $this->group);
        $row = Enrollment::query()->whereBelongsTo($learner)->sole();

        foreach ([$this->curator, $this->teacher, $this->methodist] as $user) {
            $this->denied($this->panel($user)->crud('PUT', GroupResource::class, ['name' => 'Yangi', 'starts_at' => '2027-01-11'], $this->group->id));
            $this->denied($this->panel($user)->crud('DELETE', GroupResource::class, [], $this->group->id));
            $this->denied($this->panel($user)->asyncMethod(GroupResource::class, 'addLearners', ['resourceItem' => $this->group->id, 'emails' => $learner->email]));
            $this->denied($this->panel($user)->asyncMethod(EnrollmentResource::class, 'removeFromGroup', ['resourceItem' => $row->id]));
        }
        $this->assertSame($this->group->id, $row->fresh()->group_id);
    }

    public function test_curator_previews_course_of_own_group_only(): void
    {
        $this->course->forceFill(['status' => CourseStatus::Draft])->save();

        $this->panel($this->curator)->get("/kurslar/{$this->course->slug}")->assertOk();
        $this->panel($this->person(UserRole::Curator))->get("/kurslar/{$this->course->slug}")->assertNotFound();
    }

    public function test_teacher_sees_groups_of_own_courses(): void
    {
        $this->group(Course::factory()->create(), null, 'Begona oqim');

        $this->panel($this->teacher)->get(app(GroupResource::class)->getIndexPageUrl())->assertOk()->assertSee('Yanvar oqimi')->assertDontSee('Begona oqim');
    }

    public function test_lagging_tag_shows_inactive_learners(): void
    {
        $this->learner('Faol', $this->group, ['last_activity_at' => now()]);
        $this->learner('Sekin', $this->group, ['last_activity_at' => now()->subDays(9)]);
        $this->learner('Kirmagan', $this->group, ['created_at' => now()->subDays(9)]);
        $this->learner('Tugatgan', $this->group, ['last_activity_at' => now()->subDays(9), 'completed_at' => now()->subDays(9)]);

        $this->panel($this->curator)->get(app(EnrollmentResource::class)->getIndexPageUrl(['query-tag' => 'lagging']))
            ->assertOk()->assertSee('Sekin')->assertSee('Kirmagan')->assertDontSee('Faol')->assertDontSee('Tugatgan');
    }

    // Administrator guruhni boshqaradi

    public function test_admin_creates_group_and_adds_learners_by_email(): void
    {
        $data = ['name' => 'Mart oqimi', 'course_id' => $this->course->id, 'curator_id' => $this->curator->id, 'starts_at' => '2027-03-01', 'ends_at' => '2027-05-01', 'schedule' => 'Shanba'];
        $this->panel($this->admin)->get(app(GroupResource::class)->getFormPageUrl())->assertOk();
        $this->panel($this->admin)->crud('POST', GroupResource::class, [...$data, 'ends_at' => '2027-02-01'])->assertUnprocessable();
        $this->panel($this->admin)->crud('POST', GroupResource::class, [...$data, 'name' => 'Yanvar oqimi'])->assertUnprocessable();
        $this->panel($this->admin)->crud('POST', GroupResource::class, [...$data, 'curator_id' => $this->person(UserRole::Learner)->id])->assertUnprocessable();
        $this->panel($this->admin)->crud('POST', GroupResource::class, $data)->assertSuccessful();

        $group = Group::query()->where('name', 'Mart oqimi')->sole();
        $new = $this->person(UserRole::Learner, ['email' => 'yangi@example.com']);
        $moved = $this->learner('Laylo', $this->group);

        $this->panel($this->admin)->asyncMethod(GroupResource::class, 'addLearners', ['resourceItem' => $group->id, 'emails' => ''])->assertUnprocessable();
        $response = $this->panel($this->admin)->asyncMethod(GroupResource::class, 'addLearners', [
            'resourceItem' => $group->id,
            'emails' => "Yangi@Example.com, {$moved->email}\n{$this->teacher->email}; <b>yoq</b>@example.com",
        ])->assertSuccessful();

        $this->assertStringContainsString('2 ta', $response->getContent());
        $this->assertStringContainsString($this->teacher->email, $response->getContent());
        $this->assertStringNotContainsString('<b>', stripslashes($response->getContent()));
        $this->assertEqualsCanonicalizing([$new->id, $moved->id], $group->enrollments()->pluck('user_id')->all());
        $this->assertSame(2, Enrollment::query()->count());

        $this->panel($this->admin)->get(app(GroupResource::class)->getFormPageUrl($group->id))->assertOk()->assertSee('Mart oqimi');
        $this->panel($this->admin)->get(app(EnrollmentResource::class)->getIndexPageUrl(['filter' => ['group_id' => $group->id]]))->assertOk()->assertSee('yangi@example.com');
    }

    public function test_group_keeps_its_course_and_leaves_results_when_removed(): void
    {
        $learner = $this->learner('Laylo', $this->group);
        $other = Course::factory()->create();

        $this->panel($this->admin)->crud('PUT', GroupResource::class, ['name' => 'Yangi nom', 'course_id' => $other->id, 'starts_at' => '2027-01-12'], $this->group->id)->assertSuccessful();
        $this->assertSame(['Yangi nom', $this->course->id], [$this->group->fresh()->name, $this->group->fresh()->course_id]);

        $row = Enrollment::query()->whereBelongsTo($learner)->sole();
        $this->panel($this->admin)->asyncMethod(EnrollmentResource::class, 'removeFromGroup', ['resourceItem' => $row->id])->assertSuccessful();
        $this->assertNull($row->fresh()->group_id);

        Enrollment::query()->whereKey($row->id)->update(['group_id' => $this->group->id]);
        $this->panel($this->admin)->crud('DELETE', GroupResource::class, [], $this->group->id)->assertSuccessful();
        $this->assertModelMissing($this->group);
        $this->assertNull($row->fresh()->group_id);
    }

    public function test_learner_sees_own_group(): void
    {
        $learner = $this->learner('Laylo', $this->group);
        $expected = fn (string $key) => fn (AssertableInertia $page) => $page
            ->where("{$key}.name", 'Yanvar oqimi')->where("{$key}.startsAt", '11.01.2027')->where("{$key}.schedule", 'Dushanba, 19:00')->where("{$key}.curator", $this->curator->fullName());

        $this->actingAs($learner, 'web')->get('/mening-kurslarim')->assertInertia($expected('courses.0.group'));
        $this->actingAs($learner, 'web')->get("/kurslar/{$this->course->slug}")->assertInertia($expected('learning.group'));
    }
}
