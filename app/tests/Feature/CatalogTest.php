<?php

namespace Tests\Feature;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_opens_without_courses(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')->has('courses', 0)->has('categories', 0));
    }

    public function test_home_shows_three_newest_courses(): void
    {
        foreach (range(1, 4) as $day) {
            Course::factory()->create(['title' => "Kurs {$day}", 'published_at' => now()->subDays(10 - $day)]);
        }

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('courses', 3)->where('courses.0.title', 'Kurs 4'));
    }

    #[DataProvider('hiddenStatuses')]
    public function test_unpublished_course_is_hidden_everywhere(CourseStatus $status): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $course = Course::factory()->create(['status' => $status]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('courses', 0)->has('categories', 0));
        $this->get('/kurslar')->assertInertia(fn (Assert $page) => $page->where('total', 0));
        $this->get("/kurslar/{$course->slug}")->assertNotFound();
    }

    public static function hiddenStatuses(): array
    {
        return [[CourseStatus::Draft], [CourseStatus::Review], [CourseStatus::Archived]];
    }

    public function test_filters_combine(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $data = Category::factory()->create(['slug' => 'tahlil']);
        Course::factory()->for($data)->create(['title' => 'Jadval bilan ishlash', 'level' => CourseLevel::Advanced]);
        Course::factory()->for($data)->create(['title' => 'Grafiklar']);
        Course::factory()->create(['title' => 'Jadval asoslari', 'level' => CourseLevel::Advanced]);

        $this->get('/kurslar?q=jadval&yonalish=tahlil&daraja=advanced')->assertInertia(fn (Assert $page) => $page
            ->where('total', 1)->where('courses.0.title', 'Jadval bilan ishlash'));
    }

    #[DataProvider('apostrophes')]
    public function test_search_accepts_every_uzbek_apostrophe(string $term): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        Course::factory()->create(['title' => "Sun'iy intellekt"]);

        $this->get('/kurslar?q='.urlencode($term))->assertInertia(fn (Assert $page) => $page->where('total', 1));
    }

    public static function apostrophes(): array
    {
        return [["sun'iy"], ['sun’iy'], ['sunʼiy'], ['sun‘iy'], ['sunʻiy'], ['sun`iy']];
    }

    public function test_invalid_filters_do_not_break_the_page(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        Course::factory()->create();

        $this->get('/kurslar?daraja=xato&q=%25&page=abc')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('total', 1)->where('filters.daraja', ''));
    }

    public function test_pagination_keeps_filters(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        Course::factory()->count(13)->create(['title' => 'Python']);

        $this->get('/kurslar?q=python&page=2')->assertInertia(fn (Assert $page) => $page
            ->has('courses', 1)
            ->where('pages.last', 2)
            ->where('pages.prev', fn (string $url) => str_contains($url, 'q=python')));
    }

    public function test_course_page_lists_program_without_lesson_content(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $course = Course::factory()->create();
        $module = $course->modules()->create(['title' => 'Birinchi modul']);
        $module->lessons()->create([
            'title' => 'Kirish', 'duration_minutes' => 12, 'body' => 'maxfiy-matn', 'video_url' => 'https://example.com/maxfiy-video',
        ]);

        $this->get("/kurslar/{$course->slug}")
            ->assertOk()
            ->assertDontSee('maxfiy')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Courses/Show')
                ->where('course.minutes', 12)
                ->where('course.moduleLessons', [1])
                ->where('course.modules.0.lessons.0.title', 'Kirish'));
    }

    public function test_demo_seeder_can_run_twice(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(6, Course::count());
        $this->assertSame(4, Category::count());
    }
}
