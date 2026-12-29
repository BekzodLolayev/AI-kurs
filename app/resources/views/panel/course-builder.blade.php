@php
    use App\MoonShine\Resources\BookResource;
    use App\MoonShine\Resources\LessonFileResource;
    use App\MoonShine\Resources\LessonResource;
    use App\MoonShine\Resources\ModuleResource;
    use App\MoonShine\Resources\QuestionResource;
    use App\MoonShine\Resources\QuizResource;
@endphp
<section class="kt" x-data="courseBuilder" data-course="{{ $course->id }}" data-failed="{{ __('panel.builder.failed') }}" data-saved="{{ __('moonshine::ui.saved') }}" :aria-busy="isBusy()">
    <header class="kt-top">
        <div>
            <h2 class="kt-title">{{ __('panel.builder.title') }}</h2>
            <p class="kt-muted">{{ __('panel.builder.intro') }}</p>
        </div>
        @if ($course->modules->isNotEmpty())
            <div class="kt-links">
                <button type="button" @click="toggleAll(false)">{{ __('panel.builder.collapse') }}</button>
                <button type="button" @click="toggleAll(true)">{{ __('panel.builder.expand') }}</button>
            </div>
        @endif
    </header>

    @if ($course->modules->isEmpty())
        <p class="kt-empty">{{ __('panel.builder.empty') }}</p>
    @endif

    <div @include('panel.builder.list', ['name' => 'modullar', 'items' => $course->modules, 'url' => $method(ModuleResource::class, 'reorder')])>
        @foreach ($course->modules as $module)
            @php($title = $module->translated('title'))
            <article class="kt-block" data-id="{{ $module->id }}" data-block="m{{ $module->id }}" data-key="m{{ $module->id }}" :class="isRemoved('m{{ $module->id }}') && 'is-removed'">
                <div class="kt-head">
                    @include('panel.builder.tools')
                    <button type="button" class="kt-name" @click="toggle('m{{ $module->id }}')">
                        <span class="kt-icon"><x-moonshine::icon icon="folder" size="5" /></span>
                        <span>
                            <strong>{{ $title }}</strong>
                            <span class="kt-chips">
                                <span>{{ __('panel.builder.lessons_count', ['count' => $module->lessons->count()]) }}</span>
                                @if ($module->quizzes->isNotEmpty())
                                    <span>{{ __('panel.builder.quizzes_count', ['count' => $module->quizzes->count()]) }}</span>
                                @endif
                            </span>
                        </span>
                    </button>
                    @include('panel.builder.actions', [
                        'key' => "m{$module->id}",
                        'edit' => $form(ModuleResource::class, $module),
                        'remove' => $delete(ModuleResource::class, $module),
                        'block' => "m{$module->id}",
                    ])
                </div>

                <div class="kt-body" x-show="isOpen('m{{ $module->id }}')" :inert="isRemoved('m{{ $module->id }}')">
                    @if ($module->lessons->isEmpty() && $module->quizzes->isEmpty())
                        <p class="kt-muted">{{ __('panel.builder.module_empty') }}</p>
                    @endif

                    <div @include('panel.builder.list', ['name' => "darslar-{$module->id}", 'items' => $module->lessons, 'url' => $method(LessonResource::class, 'reorder')])>
                        @foreach ($module->lessons as $lesson)
                            @include('panel.builder.lesson', ['title' => $lesson->translated('title')])
                        @endforeach
                    </div>

                    <div @include('panel.builder.list', ['name' => "testlar-{$module->id}", 'items' => $module->quizzes, 'url' => $method(QuizResource::class, 'reorder')])>
                        @foreach ($module->quizzes as $quiz)
                            @include('panel.builder.quiz', ['title' => $quiz->translated('title')])
                        @endforeach
                    </div>

                    @php($in = ['module_id' => $module->id])
                    @include('panel.builder.add', ['name' => "m{$module->id}", 'label' => __('panel.builder.add_step'), 'items' => [
                        ['film', __('panel.builder.video_lesson'), $form(LessonResource::class, null, [...$in, 'qism' => 'video'])],
                        ['play-circle', __('panel.builder.youtube_lesson'), $form(LessonResource::class, null, [...$in, 'qism' => 'youtube'])],
                        ['document-text', __('panel.builder.text_lesson'), $form(LessonResource::class, null, [...$in, 'qism' => 'matn'])],
                        ['book-open', __('panel.builder.pdf_lesson'), $form(LessonResource::class, null, [...$in, 'qism' => 'pdf'])],
                        ['check-badge', __('panel.builder.quiz'), $form(QuizResource::class, null, $in)],
                    ]])
                </div>
            </article>
        @endforeach
    </div>

    @if ($course->books->isNotEmpty())
        <h3 class="kt-subtitle">{{ __('panel.field.books') }}</h3>
        <div @include('panel.builder.list', ['name' => 'kitoblar', 'items' => $course->books, 'url' => $method(BookResource::class, 'reorder')])>
            @foreach ($course->books as $book)
                @php($title = $book->translated('title'))
                <div class="kt-block kt-head" data-id="{{ $book->id }}" data-key="b{{ $book->id }}" :class="isRemoved('b{{ $book->id }}') && 'is-removed'">
                    @include('panel.builder.tools')
                    <div class="kt-name">
                        <span class="kt-icon"><x-moonshine::icon icon="book-open" size="5" /></span>
                        <span><strong>{{ $title }}</strong><span class="kt-chips"><span>PDF</span><span>{{ $size($book->path) }}</span></span></span>
                    </div>
                    @include('panel.builder.actions', [
                        'key' => "b{$book->id}",
                        'edit' => $form(BookResource::class, $book),
                        'open' => $book->link('books.show'),
                        'openLabel' => __('panel.open_file'),
                        'remove' => $delete(BookResource::class, $book),
                    ])
                </div>
            @endforeach
        </div>
    @endif

    @include('panel.builder.add', ['name' => 'kurs', 'class' => 'kt-main', 'label' => __('panel.builder.add_block'), 'items' => [
        ['folder', __('panel.builder.module'), $form(ModuleResource::class, null, ['course_id' => $course->id])],
        ['book-open', __('panel.builder.course_book'), $form(BookResource::class, null, ['course_id' => $course->id])],
    ]])

    {{-- Saqlanmagan o'zgarish bo'lsa, ekran pastida turadi. --}}
    <div class="kt-save" x-show="hasChanges()" x-cloak role="status">
        <p>
            <strong>{{ __('panel.builder.unsaved') }}</strong>
            <span class="kt-chips">
                <span class="is-error" x-show="size('remove')">{{ __('panel.builder.will_delete') }}: <span x-text="size('remove')"></span></span>
                <span x-show="size('copy')">{{ __('panel.builder.will_copy') }}: <span x-text="size('copy')"></span></span>
                <span x-show="size('order')">{{ __('panel.builder.order_changed') }}</span>
            </span>
        </p>
        <button type="button" class="btn" :disabled="isBusy()" @click="cancel()">{{ __('panel.builder.cancel') }}</button>
        <button type="button" class="btn btn-primary" :disabled="isBusy()" @click="commit()">{{ __('moonshine::ui.save') }}</button>
    </div>
</section>
