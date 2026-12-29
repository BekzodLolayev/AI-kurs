<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Maslahatchi faqat Claude'ga emas, istalgan AI xizmatiga ulanadi. Har xizmatning kaliti alohida saqlanadi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advisor_settings', function (Blueprint $table) {
            $table->string('provider', 20)->default('claude');
            // Xizmatlarning kaliti, manzili va modeli: butun ro'yxat shifrlangan holda yotadi.
            $table->text('connections')->nullable();
        });

        foreach (DB::table('advisor_settings')->get() as $row) {
            // APP_KEY almashgan bo'lsa, eski kalit baribir ochilmaydi: sayt shu sabab ishga tushmay qolmasin.
            $key = $row->api_key === null ? null : rescue(fn () => Crypt::decryptString($row->api_key), null, false);
            DB::table('advisor_settings')->where('id', $row->id)->update([
                'connections' => Crypt::encryptString(json_encode(['claude' => [
                    'model' => $row->model,
                    'key' => $key,
                ]])),
            ]);
        }

        Schema::table('advisor_settings', fn (Blueprint $table) => $table->dropColumn(['api_key', 'api_key_hint', 'model']));
        Schema::table('advisor_questions', fn (Blueprint $table) => $table->string('model', 150)->change());
    }

    public function down(): void
    {
        Schema::table('advisor_settings', function (Blueprint $table) {
            $table->text('api_key')->nullable();
            $table->string('api_key_hint', 8)->nullable();
            $table->string('model', 60)->default('claude-sonnet-5-6');
        });

        foreach (DB::table('advisor_settings')->whereNotNull('connections')->get() as $row) {
            $claude = json_decode(Crypt::decryptString($row->connections), true)['claude'] ?? [];
            DB::table('advisor_settings')->where('id', $row->id)->update([
                'model' => $claude['model'] ?? 'claude-sonnet-5-6',
                'api_key' => ($claude['key'] ?? null) === null ? null : Crypt::encryptString($claude['key']),
                'api_key_hint' => ($claude['key'] ?? null) === null ? null : substr($claude['key'], -4),
            ]);
        }

        Schema::table('advisor_settings', fn (Blueprint $table) => $table->dropColumn(['provider', 'connections']));
    }
};
