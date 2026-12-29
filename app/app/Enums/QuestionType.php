<?php

namespace App\Enums;

enum QuestionType: string
{
    case Single = 'single';
    case Multiple = 'multiple';
    case TrueFalse = 'true_false';

    public function toString(): string
    {
        return __("panel.question.{$this->value}");
    }
}
