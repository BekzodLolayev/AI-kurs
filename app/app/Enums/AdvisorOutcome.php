<?php

namespace App\Enums;

use MoonShine\Support\Enums\Color;

enum AdvisorOutcome: string
{
    /** Javob yozilmoqda yoki yarmida uzilib qolgan. */
    case Pending = 'pending';
    case Answered = 'answered';
    /** Saytda bunday ma'lumot topilmagan. */
    case Unknown = 'unknown';
    case OffTopic = 'off_topic';
    case Failed = 'failed';

    public function toString(): string
    {
        return __("panel.advisor.outcome.{$this->value}");
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Pending, self::OffTopic => Color::GRAY,
            self::Answered => Color::GREEN,
            self::Unknown => Color::YELLOW,
            self::Failed => Color::RED,
        };
    }
}
