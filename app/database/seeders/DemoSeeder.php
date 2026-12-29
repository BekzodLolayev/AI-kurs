<?php

namespace Database\Seeders;

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Namuna kurslar. Qayta ishga tushirilsa, borlarini takrorlamaydi. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $categories = [];
            foreach ([
                ['suniy-intellekt', "Sun'iy intellekt", 'anor', 'Искусственный интеллект', 'Artificial intelligence'],
                ['dasturlash', 'Dasturlash', 'nil', 'Программирование', 'Programming'],
                ['malumotlar-tahlili', "Ma'lumotlar tahlili", 'pista', 'Анализ данных', 'Data analysis'],
                ['ish-jarayoni', 'Ish jarayoni', 'zafar', 'Рабочие процессы', 'Workflow'],
            ] as $i => [$slug, $name, $color, $ru, $en]) {
                $categories[$slug] = Category::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'name_ru' => $ru, 'name_en' => $en, 'color' => $color, 'position' => $i],
                );
            }

            $teachers = array_map($this->teacher(...), ['Namuna', 'Sinov']);

            foreach ($this->courses() as $i => $data) {
                if (Course::where('slug', $data['slug'])->exists()) {
                    continue;
                }

                $course = new Course([
                    'category_id' => $categories[$data['category']]->id,
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'summary' => $data['summary'],
                    'description' => $data['description'],
                    'level' => $data['level'],
                ]);
                $course->teacher_id = $teachers[$i % count($teachers)]->id;
                $course->status = CourseStatus::Published;
                $course->published_at = now()->subDays($i);
                $course->save();

                $first = true;
                foreach (array_keys($data['modules']) as $m => $moduleTitle) {
                    $module = $course->modules()->create(['title' => $moduleTitle, 'position' => $m]);
                    foreach ($data['modules'][$moduleTitle] as $l => [$title, $minutes]) {
                        $module->lessons()->create([
                            'title' => $title,
                            'duration_minutes' => $minutes,
                            'position' => $l,
                            'is_preview' => $first,
                        ]);
                        $first = false;
                    }
                }
            }
        });
    }

    private function teacher(string $name): User
    {
        $email = Str::lower($name).'-oqituvchi@example.com';
        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->fill(['name' => $name, 'surname' => "o'qituvchi", 'password' => Str::random(40)]);
            $user->role = UserRole::Teacher;
            $user->save();
        }

        return $user;
    }

    private function courses(): array
    {
        return [
            [
                'category' => 'suniy-intellekt',
                'slug' => 'suniy-intellekt-asoslari',
                'title' => "Sun'iy intellekt asoslari",
                'summary' => 'AI nima qila oladi, qayerda xato qiladi va undan qanday xavfsiz foydalaniladi.',
                'description' => "Kurs texnik tayyorgarlik talab qilmaydi. Til modellari javobni qanday tuzishini oddiy misollarda ko'rasiz, ularning xatosini topishni va shaxsiy ma'lumotni himoya qilishni mashq qilasiz.",
                'level' => 'beginner',
                'modules' => [
                    'AI bilan tanishuv' => [['AI nima va nima emas', 8], ['Til modeli javobni qanday tuzadi', 12], ['Kundalik misollar', 9]],
                    'Imkoniyat va chegaralar' => [['Model nega xato yozadi', 11], ['Javobni manbadan tekshirish', 14], ["Qaysi ishni AI'ga bermaslik kerak", 10]],
                    'Xavfsiz foydalanish' => [["Shaxsiy va maxfiy ma'lumotlar", 12], ['Mualliflik huquqi', 9]],
                ],
            ],
            [
                'category' => 'suniy-intellekt',
                'slug' => 'aniq-sorov-yozish',
                'title' => "AI uchun aniq so'rov yozish",
                'summary' => 'Vazifa, kontekst va namuna bilan kerakli natijani birinchi urinishlardayoq olish.',
                'description' => "Har darsda bitta zaif so'rovni olib, uni bosqichma-bosqich yaxshilaysiz. Kurs oxirida o'z ishingiz uchun qayta ishlatiladigan so'rovlar to'plami tayyor bo'ladi.",
                'level' => 'beginner',
                'modules' => [
                    "So'rov tuzilishi" => [['Vazifani aniq aytish', 9], ['Kontekst berish', 11], ['Javob shaklini belgilash', 8], ["Namuna qo'shish", 12]],
                    'Natijani yaxshilash' => [["So'rovni bosqichlarga bo'lish", 13], ['Xato javobdan keyin nima yoziladi', 10], ["Shaxsiy so'rovlar to'plami", 15]],
                ],
            ],
            [
                'category' => 'ish-jarayoni',
                'slug' => 'hujjatlar-bilan-ishlashda-ai',
                'title' => 'Hujjatlar bilan ishlashda AI',
                'summary' => 'Xat, hisobot va bayonnomalarni tezroq tayyorlash hamda uzun matnni qisqartirish.',
                'description' => "Ish xatlari, hisobotlar va yig'ilish bayonnomalari ustida amaliy mashqlar. Har bir matnni yuborishdan oldin nimani tekshirish kerakligi alohida ko'rsatiladi.",
                'level' => 'beginner',
                'modules' => [
                    'Matn tayyorlash' => [['Ish xati', 10], ['Hisobot rejasi', 12], ['Uslubni moslash', 9]],
                    'Matnni qayta ishlash' => [['Uzun hujjatni qisqartirish', 13], ["Yig'ilish bayonnomasi", 14], ['Tarjimani tekshirish', 11]],
                    'Yakuniy tekshiruv' => [['Raqam, ism va sanalar', 8], ["Maxfiy ma'lumotni olib tashlash", 10]],
                ],
            ],
            [
                'category' => 'dasturlash',
                'slug' => 'python-noldan',
                'title' => 'Python noldan',
                'summary' => 'Birinchi dasturdan fayllar bilan ishlaydigan kichik loyihagacha.',
                'description' => 'Dasturlashni endi boshlayotganlar uchun. Har dars qisqa tushuntirish va mustaqil yoziladigan koddan iborat, oxirida xarajatlarni hisoblaydigan dastur tuzasiz.',
                'level' => 'beginner',
                'modules' => [
                    'Birinchi qadamlar' => [["Python'ni o'rnatish", 10], ["O'zgaruvchilar", 14], ['Shartlar', 15], ['Sikllar', 18]],
                    "Ma'lumotlar" => [["Ro'yxatlar", 16], ["Lug'atlar", 15], ['Fayl bilan ishlash', 20]],
                    'Loyiha' => [['Funksiyalar', 17], ['Xatolarni topish', 14], ['Xarajatlar dasturi', 35]],
                ],
            ],
            [
                'category' => 'malumotlar-tahlili',
                'slug' => 'jadvaldan-xulosagacha',
                'title' => 'Jadvaldan xulosagacha',
                'summary' => "Ma'lumotni tozalash, taqqoslash va grafik orqali tushunarli qilib ko'rsatish.",
                'description' => "Tartibsiz jadvaldan boshlab, asosli xulosagacha boramiz. O'rtacha qiymat qachon chalg'itishini va qaysi savolga qaysi grafik mosligini o'rganasiz.",
                'level' => 'intermediate',
                'modules' => [
                    "Ma'lumotni tayyorlash" => [['Takror va bo\'sh qatorlar', 13], ['Sana va raqam formati', 11]],
                    'Tahlil' => [["O'rtacha va mediana", 14], ['Guruhlab taqqoslash', 16], ["Bog'liqlik va sabab farqi", 15]],
                    'Natijani ko\'rsatish' => [['Grafik tanlash', 12], ['Bir sahifalik xulosa', 18]],
                ],
            ],
            [
                'category' => 'dasturlash',
                'slug' => 'ai-api-bilan-ilova',
                'title' => 'AI API bilan ilova yaratish',
                'summary' => 'Dasturga til modelini ulash, xarajatni nazorat qilish va javobni tekshirish.',
                'description' => "Python'ni biladiganlar uchun. Hujjat bo'yicha savolga javob beradigan ilovani noldan quramiz, uning sifatini o'lchaymiz va xatolarga tayyorlaymiz.",
                'level' => 'advanced',
                'modules' => [
                    'Ulanish' => [['API kalitini xavfsiz saqlash', 9], ["Birinchi so'rov", 15], ['Javobni oqim bilan chiqarish', 14]],
                    'Hujjat bilan ishlash' => [["Matnni bo'laklash", 16], ['Mos parchani topish', 22], ['Manba bilan javob', 18]],
                    'Ishga tayyorlash' => [['Sifatni o\'lchash', 20], ['Xarajat va tezlik', 14], ['Xatolarni boshqarish', 16]],
                ],
            ],
        ];
    }
}
