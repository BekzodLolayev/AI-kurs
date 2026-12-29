@php
    use App\MoonShine\Resources\QuestionResource;
    use App\MoonShine\Resources\QuizResource;
@endphp
<article class="kt-block kt-inner" data-id="{{ $quiz->id }}" data-block="q{{ $quiz->id }}" data-key="q{{ $quiz->id }}" :class="isRemoved('q{{ $quiz->id }}') && 'is-removed'">
    <div class="kt-head">
        @include('panel.builder.tools')
        <button type="button" class="kt-name" @click="toggle('q{{ $quiz->id }}')">
            <span class="kt-icon"><x-moonshine::icon icon="check-badge" size="5" /></span>
            <span>
                <strong>{{ $title }}</strong>
                <span class="kt-chips">
                    <span class="is-quiz">{{ __('panel.builder.quiz') }}</span>
                    <span @class(['is-warning' => $quiz->questions->isEmpty()])>{{ __('panel.builder.questions_count', ['count' => $quiz->questions->count()]) }}</span>
                    <span>{{ __('panel.builder.pass', ['count' => $quiz->pass_percent]) }}</span>
                </span>
            </span>
        </button>
        @include('panel.builder.actions', [
            'key' => "q{$quiz->id}",
            'edit' => $form(QuizResource::class, $quiz),
            'copy' => $method(QuizResource::class, 'duplicate', $quiz),
            'open' => route('quizzes.show', [$course, $quiz]),
            'remove' => $delete(QuizResource::class, $quiz),
            'block' => "q{$quiz->id}",
        ])
    </div>

    <div class="kt-body" x-show="isOpen('q{{ $quiz->id }}')" :inert="isRemoved('q{{ $quiz->id }}')">
        @if ($quiz->questions->isEmpty())
            <p class="kt-muted">{{ __('panel.builder.quiz_empty') }}</p>
        @endif

        <div @include('panel.builder.list', ['name' => "savollar-{$quiz->id}", 'items' => $quiz->questions, 'url' => $method(QuestionResource::class, 'reorder'), 'class' => 'kt-numbered'])>
            @foreach ($quiz->questions as $question)
                @php($questionText = $question->translated('text'))
                <div class="kt-part" data-id="{{ $question->id }}" data-key="n{{ $question->id }}" :class="isRemoved('n{{ $question->id }}') && 'is-removed'">
                    @include('panel.builder.tools', ['title' => Str::limit($questionText, 60)])
                    <div class="kt-part-text">
                        <strong class="kt-number">{{ $questionText }}</strong>
                        <ul class="kt-answers">
                            @foreach ($question->answers as $answer)
                                <li @class(['is-correct' => $answer->is_correct])>{{ $answer->translated('text') }}@if ($answer->is_correct) <span class="kt-sr">({{ __('panel.field.is_correct') }})</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>
                    @include('panel.builder.actions', [
                        'title' => Str::limit($questionText, 60),
                        'key' => "n{$question->id}",
                        'edit' => $form(QuestionResource::class, $question),
                        'copy' => $method(QuestionResource::class, 'duplicate', $question),
                        'remove' => $delete(QuestionResource::class, $question),
                    ])
                </div>
            @endforeach
        </div>

        <div class="kt-add">
            <button type="button" class="kt-add-btn" @click="form($el)" data-url="{{ $form(QuestionResource::class, null, ['quiz_id' => $quiz->id]) }}" data-title="{{ __('panel.builder.add_question') }}">
                <x-moonshine::icon icon="plus" size="4" /> {{ __('panel.builder.add_question') }}
            </button>
        </div>
    </div>
</article>
