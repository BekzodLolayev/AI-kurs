<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Jadval => ustun => uzunligi (null: uzun matn). Yo'nalishlarda tarjima ustunlari bor. */
    private const COLUMNS = [
        'courses' => ['title' => 255, 'summary' => 300, 'description' => null],
        'modules' => ['title' => 255],
        'lessons' => ['title' => 255, 'body' => null, 'video_url' => 255],
        'lesson_files' => ['title' => 255],
        'quizzes' => ['title' => 255],
        'questions' => ['text' => null],
        'answers' => ['text' => 500],
        'groups' => ['name' => 255, 'schedule' => 255],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column => $length) {
                    foreach (['ru', 'en'] as $code) {
                        ($length ? $table->string("{$column}_{$code}", $length) : $table->mediumText("{$column}_{$code}"))->nullable();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $name => $columns) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(
                collect($columns)->keys()->flatMap(fn (string $column) => ["{$column}_ru", "{$column}_en"])->all(),
            ));
        }
    }
};
