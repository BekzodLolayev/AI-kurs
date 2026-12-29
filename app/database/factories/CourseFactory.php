<?php

namespace Database\Factories;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'teacher_id' => User::factory(),
            'title' => fake()->sentence(4),
            'slug' => fake()->unique()->slug(4),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'level' => CourseLevel::Beginner,
            'status' => CourseStatus::Published,
            'published_at' => now(),
        ];
    }
}
