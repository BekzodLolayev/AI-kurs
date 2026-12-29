<?php

namespace App\Http\Resources;

use App\Models\Course;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseCardResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->translated('title'),
            'summary' => $this->translated('summary'),
            'cover' => $this->coverUrl(),
            'level' => $this->level->value,
            'category' => [
                'name' => $this->category->translated('name'),
                'slug' => $this->category->slug,
                'color' => $this->category->color,
            ],
            'teacher' => $this->teacher->fullName(),
            // Har bir moduldagi darslar soni: muqova naqshi shundan chiziladi.
            'moduleLessons' => $this->modules->map(fn (Module $m) => (int) $m->lessons_count)->all(),
            'minutes' => (int) $this->modules->sum('lessons_sum_duration_minutes'),
        ];
    }
}
