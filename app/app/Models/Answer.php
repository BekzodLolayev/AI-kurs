<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['text', 'text_ru', 'text_en', 'is_correct'])]
class Answer extends Model
{
    use Translatable;

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }
}
