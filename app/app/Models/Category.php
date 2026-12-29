<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Translatable;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'name_ru', 'name_en', 'slug', 'color', 'position'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasSlug, Translatable;

    public const COLORS = ['anor', 'nil', 'pista', 'zafar'];

    protected function slugSource(): string
    {
        return $this->name;
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
