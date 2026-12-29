<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bitta qator: onlayn maslahatchining sozlamalari.
        Schema::create('advisor_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            // Shifrlangan holda yotadi (APP_KEY bilan).
            $table->text('api_key')->nullable();
            $table->string('api_key_hint', 8)->nullable();
            $table->string('model', 60);
            $table->string('greeting', 500)->nullable();
            $table->string('greeting_ru', 500)->nullable();
            $table->string('greeting_en', 500)->nullable();
            $table->unsignedInteger('guest_daily_limit');
            $table->unsignedInteger('user_daily_limit');
            $table->unsignedInteger('monthly_limit_usd');
            $table->timestamps();
        });

        // Administrator qo'shgan savol-javoblar: narx, aloqa, qabul tartibi.
        Schema::create('advisor_facts', function (Blueprint $table) {
            $table->id();
            $table->string('question', 300);
            $table->string('question_ru', 300)->nullable();
            $table->string('question_en', 300)->nullable();
            $table->text('answer');
            $table->text('answer_ru')->nullable();
            $table->text('answer_en')->nullable();
            $table->timestamps();
        });

        Schema::create('advisor_questions', function (Blueprint $table) {
            $table->id();
            $table->string('conversation', 36);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Kirmagan odamning seansdagi tasodifiy belgisi.
            $table->string('visitor', 36)->nullable();
            $table->string('locale', 5);
            $table->text('question');
            $table->text('answer')->nullable();
            $table->json('sources')->nullable();
            $table->string('outcome', 20);
            $table->string('error', 60)->nullable();
            $table->string('model', 60);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            // Dollarning milliondan bir ulushi.
            $table->unsignedBigInteger('cost')->default(0);
            $table->timestamps();
            $table->index('created_at');
            $table->index(['visitor', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor_questions');
        Schema::dropIfExists('advisor_facts');
        Schema::dropIfExists('advisor_settings');
    }
};
