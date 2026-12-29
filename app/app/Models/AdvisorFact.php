<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Maslahatchi uchun qo'shimcha savol-javob. Uni saytga kirgan har kim so'rab bilishi mumkin. */
#[Fillable(['question', 'question_ru', 'question_en', 'answer', 'answer_ru', 'answer_en'])]
class AdvisorFact extends Model
{
    use Translatable;
}
