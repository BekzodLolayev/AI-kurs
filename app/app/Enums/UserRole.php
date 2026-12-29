<?php

namespace App\Enums;

use MoonShine\Support\Enums\Color;

enum UserRole: string
{
    case Learner = 'learner';
    case Teacher = 'teacher';
    case Curator = 'curator';
    case Methodist = 'methodist';
    case Admin = 'admin';

    public function toString(): string
    {
        return __("panel.role.{$this->value}");
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Learner => Color::GRAY,
            self::Teacher => Color::BLUE,
            self::Curator => Color::GREEN,
            self::Methodist => Color::PURPLE,
            self::Admin => Color::RED,
        };
    }
}
