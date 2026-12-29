<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Xatlar shu tilda yuboriladi.
            $table->string('locale', 2)->nullable();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_ru')->nullable();
            $table->string('name_en')->nullable();
        });

        foreach ([
            "Sun'iy intellekt" => ['Искусственный интеллект', 'Artificial intelligence'],
            'Dasturlash' => ['Программирование', 'Programming'],
            "Ma'lumotlar tahlili" => ['Анализ данных', 'Data analysis'],
            'Ish jarayoni' => ['Рабочие процессы', 'Workflow'],
        ] as $name => [$ru, $en]) {
            DB::table('categories')->where('name', $name)->update(['name_ru' => $ru, 'name_en' => $en]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('locale'));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn(['name_ru', 'name_en']));
    }
};
