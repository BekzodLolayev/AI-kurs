@php
    use App\MoonShine\Resources\LessonFileResource;
    use App\MoonShine\Resources\LessonResource;

    $videos = $lesson->files->filter->isVideo();
    $youtube = $lesson->translated('video_url');
    $text = filled($lesson->translated('body'));
    $files = $lesson->files->count() - $videos->count();
    $in = ['lesson_id' => $lesson->id];
    $hasVideo = $youtube || $videos->isNotEmpty();
@endphp
<article class="kt-block kt-inner" data-id="{{ $lesson->id }}" data-block="l{{ $lesson->id }}" data-key="l{{ $lesson->id }}" :class="isRemoved('l{{ $lesson->id }}') && 'is-removed'">
    <div class="kt-head">
        @include('panel.builder.tools')
        <button type="button" class="kt-name" @click="toggle('l{{ $lesson->id }}')">
            <span class="kt-icon"><x-moonshine::icon :icon="$hasVideo ? 'play' : 'document-text'" size="5" /></span>
            <span>
                <strong>{{ $title }}</strong>
                <span class="kt-chips">
                    @if ($videos->isNotEmpty())<span class="is-video">{{ __('panel.builder.video') }}@if ($videos->count() > 1) ({{ $videos->count() }})@endif</span>@endif
                    @if ($youtube)<span class="is-video">{{ __('panel.builder.youtube') }}</span>@endif
                    @if ($text)<span>{{ __('panel.builder.text') }}</span>@endif
                    @if ($files)<span>{{ __('panel.field.files') }}: {{ $files }}</span>@endif
                    @if (! $hasVideo && ! $text && ! $files)<span class="is-warning">{{ __('panel.builder.is_empty') }}</span>@endif
                    @if ($lesson->duration_minutes)<span>{{ __('panel.builder.minutes', ['count' => $lesson->duration_minutes]) }}</span>@endif
                    @if ($lesson->is_preview)<span class="is-free">{{ __('panel.builder.preview') }}</span>@endif
                </span>
            </span>
        </button>
        @include('panel.builder.actions', [
            'key' => "l{$lesson->id}",
            'edit' => $form(LessonResource::class, $lesson, ['qism' => 'sozlama']),
            'copy' => $method(LessonResource::class, 'duplicate', $lesson),
            'open' => route('lessons.show', [$course, $lesson]),
            'remove' => $delete(LessonResource::class, $lesson),
            'block' => "l{$lesson->id}",
        ])
    </div>

    <div class="kt-body" x-show="isOpen('l{{ $lesson->id }}')" :inert="isRemoved('l{{ $lesson->id }}')">
        @if (! $hasVideo && ! $text && ! $files)
            <p class="kt-muted">{{ __('panel.builder.lesson_empty') }}</p>
        @endif

        @if ($youtube)
            <div class="kt-part" data-key="l{{ $lesson->id }}-youtube" :class="isRemoved('l{{ $lesson->id }}-youtube') && 'is-removed'">
                <span class="kt-icon"><x-moonshine::icon icon="play-circle" size="5" /></span>
                <div class="kt-part-text">
                    <strong>{{ __('panel.builder.youtube') }}</strong>
                    <a href="{{ $youtube }}" target="_blank" rel="noopener noreferrer">{{ $youtube }}</a>
                </div>
                @include('panel.builder.actions', [
                    'title' => __('panel.builder.youtube'),
                    'key' => "l{$lesson->id}-youtube",
                    'edit' => $form(LessonResource::class, $lesson, ['qism' => 'youtube']),
                    'remove' => $method(LessonResource::class, 'clear', $lesson, ['qism' => 'youtube']),
                    'removeMethod' => 'POST',
                ])
            </div>
        @endif

        @if ($text)
            <div class="kt-part" data-key="l{{ $lesson->id }}-matn" :class="isRemoved('l{{ $lesson->id }}-matn') && 'is-removed'">
                <span class="kt-icon"><x-moonshine::icon icon="document-text" size="5" /></span>
                <div class="kt-part-text">
                    <strong>{{ __('panel.field.body') }}</strong>
                    <p class="kt-muted">{{ $excerpt($lesson) }}</p>
                </div>
                @include('panel.builder.actions', [
                    'title' => __('panel.field.body'),
                    'key' => "l{$lesson->id}-matn",
                    'edit' => $form(LessonResource::class, $lesson, ['qism' => 'matn']),
                    'remove' => $method(LessonResource::class, 'clear', $lesson, ['qism' => 'matn']),
                    'removeMethod' => 'POST',
                ])
            </div>
        @endif

        <div @include('panel.builder.list', ['name' => "fayllar-{$lesson->id}", 'items' => $lesson->files, 'url' => $method(LessonFileResource::class, 'reorder')])>
            @foreach ($lesson->files as $file)
                @php($fileTitle = $file->translated('title'))
                @php($url = $file->link('panel.lesson-files.show'))
                <div class="kt-part" data-id="{{ $file->id }}" data-key="f{{ $file->id }}" :class="isRemoved('f{{ $file->id }}') && 'is-removed'">
                    @include('panel.builder.tools', ['title' => $fileTitle])
                    <div class="kt-part-text">
                        <strong>{{ $fileTitle }}</strong>
                        <span class="kt-chips"><span @class(['is-video' => $file->isVideo()])>{{ Str::upper($file->extension()) }}</span><span>{{ $size($file->path) }}</span></span>
                        @if ($file->isVideo())
                            {{-- Yopiq darsning videosi yuklanmaydi. --}}
                            <template x-if="isOpen('l{{ $lesson->id }}')">
                                <video src="{{ $url }}#t=0.5" controls playsinline preload="metadata" aria-label="{{ $fileTitle }}"></video>
                            </template>
                        @endif
                    </div>
                    @include('panel.builder.actions', [
                        'title' => $fileTitle,
                        'key' => "f{$file->id}",
                        'edit' => $form(LessonFileResource::class, $file),
                        'open' => $url,
                        'openLabel' => __('panel.download'),
                        'openIcon' => 'arrow-down-tray',
                        'remove' => $delete(LessonFileResource::class, $file),
                    ])
                </div>
            @endforeach
        </div>

        @include('panel.builder.add', ['name' => "l{$lesson->id}", 'label' => __('panel.builder.add_part'), 'items' => [
            ['film', __('panel.builder.video'), $form(LessonFileResource::class, null, [...$in, 'qism' => 'video'])],
            ...($youtube ? [] : [['play-circle', __('panel.builder.youtube'), $form(LessonResource::class, $lesson, ['qism' => 'youtube'])]]),
            ...($text ? [] : [['document-text', __('panel.builder.text'), $form(LessonResource::class, $lesson, ['qism' => 'matn'])]]),
            ['book-open', __('panel.builder.pdf'), $form(LessonFileResource::class, null, [...$in, 'qism' => 'pdf'])],
            ['paper-clip', __('panel.builder.file'), $form(LessonFileResource::class, null, $in)],
        ]])
    </div>
</article>
