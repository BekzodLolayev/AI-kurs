<?php

namespace App\MoonShine\Resources;

use App\Models\Concerns\BelongsToCourse;
use App\Models\Course;
use App\MoonShine\Panel;
use App\Support\ContentCopy;
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Support\Attributes\AsyncMethod;

/**
 * Kurs ichidagi qismlar uchun umumiy qoidalar. Ota yozuv (masalan, darsning moduli)
 * faqat yaratish paytida, huquq tekshirilgandan keyin belgilanadi va keyin o'zgarmaydi.
 */
abstract class ContentResource extends PanelResource
{
    protected string $column = 'title';

    /** Modeldagi ota bog'lanish nomi, masalan "module". */
    protected string $parent;

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        $builder->visibleTo(Panel::user());

        return $builder;
    }

    public function parentKeyName(): string
    {
        return $this->getModel()->{$this->parent}()->getForeignKeyName();
    }

    /** Yaratish formasi uchun qoida: ota yozuv bor va foydalanuvchi uni o'zgartira oladi. */
    public function parentRules(): array
    {
        return [$this->parentKeyName() => ['required', 'integer', function (string $key, mixed $value, Closure $fail) {
            if (! Panel::can('update', $this->findParent((int) $value))) {
                $fail(__('panel.error.parent'));
            }
        }]];
    }

    protected function beforeCreating(DataWrapperContract $item): DataWrapperContract
    {
        $model = $item->getOriginal();
        $parent = $this->findParent(request()->integer($this->parentKeyName()));
        Panel::authorize('update', $parent);

        $model->{$this->parent}()->associate($parent);
        $model->position = 1 + (int) $model->newQuery()
            ->where($this->parentKeyName(), $parent->getKey())
            ->max('position');

        return $item;
    }

    #[AsyncMethod]
    public function reorder(Request $request): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $request->string('data')->toString())))));
        $items = $this->getModel()->newQuery()->whereKey($ids)->get()->keyBy(fn (Model $item) => $item->getKey());
        $parents = $items->pluck($this->parentKeyName())->unique();

        if ($ids === [] || $items->count() !== count($ids) || $parents->count() !== 1) {
            throw ValidationException::withMessages(['data' => __('panel.error.forbidden')]);
        }

        Panel::authorize('update', $items->first());

        DB::transaction(function () use ($ids, $items) {
            foreach ($ids as $index => $id) {
                $items[$id]->update(['position' => $index + 1]);
            }
        });

        session()->flash('toast', ['type' => 'success', 'message' => __('panel.reordered')]);
    }

    /** Nusxa asl yozuvning ostida turadi. Faqat dars, test va savolda bor. */
    #[AsyncMethod]
    public function duplicate(): void
    {
        $item = $this->getItemOrFail();
        Panel::authorize('update', $item);
        ContentCopy::of($item);

        session()->flash('toast', ['type' => 'success', 'message' => __('panel.builder.copied')]);
    }

    /** @param array<string, mixed> $params */
    public function methodUrl(string $method, ?Model $item = null, array $params = []): string
    {
        return $this->getRouter()->getEndpoints()->method(
            $method,
            params: array_filter([...$params, 'resourceItem' => $item?->getKey()]),
            page: $this->getIndexPage(),
            resource: $this,
        );
    }

    private function findParent(int $id): (Model&BelongsToCourse)|Course|null
    {
        return $this->getModel()->{$this->parent}()->getRelated()->newQuery()->find($id);
    }
}
