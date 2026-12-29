<?php

namespace App\Enums;

use MoonShine\Support\Enums\Color;

enum CourseStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Published = 'published';
    case Archived = 'archived';

    public function toString(): string
    {
        return __("panel.status.{$this->value}");
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Draft => Color::GRAY,
            self::Review => Color::YELLOW,
            self::Published => Color::GREEN,
            self::Archived => Color::SECONDARY,
        };
    }
}
