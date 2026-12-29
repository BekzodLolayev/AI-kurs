<?php

namespace App\Http\Controllers;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Http\Resources\CourseCardResource;
use App\Learning\CoursePath;
use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): Response
    {
        // Noto'g'ri filtr xato bermaydi, shunchaki hisobga olinmaydi.
        $search = Str::limit(trim($request->string('q')->toString()), 100, '');
        $category = $request->string('yonalish')->toString();
        $level = $request->enum('daraja', CourseLevel::class);

        $courses = Course::published()
            ->forCard()
            ->when($search !== '', fn ($q) => $q->search($search))
            ->when($category !== '', fn ($q) => $q->whereRelation('category', 'slug', $category))
            ->when($level, fn ($q) => $q->where('level', $level))
            ->latest('published_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('Courses/Index', [
            'courses' => CourseCardResource::collection($courses->getCollection())->resolve(),
            'total' => $courses->total(),
            'pages' => [
                'current' => $courses->currentPage(),
                'last' => $courses->lastPage(),
                'prev' => $courses->previousPageUrl(),
                'next' => $courses->nextPageUrl(),
            ],
            'categories' => self::categories(),
            'filters' => [
                'q' => $search,
                'yonalish' => $category,
                'daraja' => $level?->value ?? '',
            ],
        ]);
    }

    public function show(Course $course): Response
    {
        // Nashr qilinmagan kursni faqat uni boshqaradigan o'qituvchi yoki administrator ko'radi.
        $path = CoursePath::forVisitor($course);

        $course->load(['category', 'teacher', 'books']);
        $course->modules->loadCount('lessons')->loadSum('lessons', 'duration_minutes');

        return Inertia::render('Courses/Show', [
            'isPreview' => $path->isManagerView() && $course->status !== CourseStatus::Published,
            'learning' => $path->isLearning() ? [
                'percent' => $path->percent(),
                'isCompleted' => $path->enrollment->completed_at !== null,
                'hasNext' => $path->next() !== null,
                'group' => $path->enrollment->group?->forPage(),
            ] : null,
            'course' => [
                ...CourseCardResource::make($course)->resolve(),
                'description' => $course->translated('description'),
                'languages' => $course->languages(),
                'modules' => $path->outline(),
            ],
            'books' => $course->books->map(fn (Book $book) => [
                'id' => $book->id,
                'title' => $book->translated('title'),
                'url' => $path->canReadBooks() ? $book->link('books.show') : null,
            ]),
        ]);
    }

    /** Nashr qilingan kursi bor yo'nalishlar. */
    public static function categories(): Collection
    {
        return Category::query()
            ->withCount(['courses' => fn ($q) => $q->published()])
            ->orderBy('position')
            ->get()
            ->filter(fn (Category $c) => $c->courses_count > 0)
            ->map(fn (Category $c) => [
                'name' => $c->translated('name'),
                'slug' => $c->slug,
                'color' => $c->color,
                'count' => $c->courses_count,
            ])
            ->values();
    }
}
