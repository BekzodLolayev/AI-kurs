<?php

namespace App\MoonShine\Resources;

use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

abstract class PanelResource extends ModelResource
{
    /** MoonShine'da bu sukut bo'yicha o'chiq: usiz app/Policies'dagi qoidalar umuman tekshirilmaydi. */
    protected bool $withPolicy = true;

    /** Jadval qatorida joy kam: tugmadan faqat belgi qoladi, nomi ustiga borganda chiqadi. */
    public static function iconOnly(ActionButtonContract $button): ActionButtonContract
    {
        $title = $button->getLabel();

        return $button->setLabel('')->square()->showInLine()->customAttributes(['title' => $title, 'aria-label' => $title]);
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW, Action::MASS_DELETE);
    }

    /** Ro'yxatda ko'rinmaydigan yozuv to'g'ridan-to'g'ri manzil orqali ham topilmaydi. */
    protected function modifyItemQueryBuilder(Builder $builder): Builder
    {
        return $this->modifyQueryBuilder($builder);
    }
}
