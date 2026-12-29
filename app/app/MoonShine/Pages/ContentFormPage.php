<?php

namespace App\MoonShine\Pages;

use App\Models\Book;
use App\Models\LessonFile;
use App\MoonShine\Components\CourseBuilder;
use App\MoonShine\Resources\ContentResource;
use App\MoonShine\Resources\CourseResource;
use Illuminate\Http\UploadedFile;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\AlpineJs;
use MoonShine\Support\Enums\JsEvent;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modul, dars, fayl, test, savol va kitob formalari. Ular alohida sahifa emas:
 * kurs sahifasidagi oynada ochiladi (CourseBuilder).
 */
abstract class ContentFormPage extends FormPage
{
    protected const REPLACEMENT = 'yangi_fayl';

    /** @return array<string, mixed> */
    abstract protected function contentRules(bool $creating): array;

    final protected function rules(DataWrapperContract $item): array
    {
        $creating = $item->getKey() === null;

        return [...$this->contentRules($creating), ...($creating ? $this->contentResource()->parentRules() : [])];
    }

    protected function isCreating(): bool
    {
        return $this->getResource()->getItem()?->getKey() === null;
    }

    /** Oyna nimani so'rayotgani, masalan darsning faqat videosi. Bo'sh bo'lsa, to'liq forma. */
    protected static function part(): string
    {
        return request()->string('qism')->toString();
    }

    /**
     * Tahrirlash oynasidagi "almashtirish" maydoni. Modelda bunday ustun yo'q: yangi fayl eskisining o'rniga o'tadi.
     *
     * @param  list<string>  $extensions
     */
    protected static function replacement(array $extensions, bool $isVideo = false): File
    {
        return File::make(__($isVideo ? 'panel.builder.replace_video' : 'panel.builder.replace_file'), self::REPLACEMENT)
            ->allowedExtensions($extensions)
            ->hint(__('panel.builder.replace_hint'))
            ->onApply(fn (Book|LessonFile $item) => $item)
            ->onAfterApply(fn (Book|LessonFile $item, mixed $file) => $file instanceof UploadedFile ? $item->replaceWith($file) : $item);
    }

    protected function buttons(): ListOf
    {
        return new ListOf(ActionButtonContract::class, []);
    }

    /** Saqlash manzili ham ota yozuvni va qismni biladi, shuning uchun formada yashirin maydon kerak emas. */
    protected function getFormAction(): string
    {
        $params = request()->only(['qism', $this->contentResource()->parentKeyName()]);

        return parent::getFormAction().'?'.http_build_query([...$params, '_without-redirect' => 1]);
    }

    protected function modifyFormComponent(FormBuilderContract $component): FormBuilderContract
    {
        return $component->async(events: [AlpineJs::event(JsEvent::FRAGMENT_UPDATED, CourseBuilder::FRAGMENT)]);
    }

    /** Eski havola yoki xatcho'p orqali kirilsa, kurs sahifasi ochiladi. */
    protected function modifyResponse(): ?Response
    {
        if (request()->boolean('oyna')) {
            return parent::modifyResponse();
        }

        $course = $this->getResource()->getItem()?->owningCourse();
        $courses = app(CourseResource::class);

        return redirect($course ? $courses->getFormPageUrl($course->id) : $courses->getIndexPageUrl());
    }

    private function contentResource(): ContentResource
    {
        /** @var ContentResource */
        return $this->getResource();
    }
}
