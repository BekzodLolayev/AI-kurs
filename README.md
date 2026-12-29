# AI Kurs

Masofaviy ta'lim sayti: kurslar, video darslar, kitoblar, testlar, sertifikatlar va onlayn maslahatchi. Sayt o'zbek, rus va ingliz tillarida ishlaydi.

- Sayt: Laravel 13, Inertia, Vue 3, TypeScript
- Boshqaruv paneli: MoonShine (`/admin`)
- Baza: MySQL yoki PostgreSQL
- Hammasi Docker konteynerlarida ishlaydi

## Ishga tushirish

1. `.env.example` nusxasini `.env` nomi bilan saqlang va qiymatlarni to'ldiring. `APP_KEY` uchun:

   ```
   docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32));"
   ```

2. Konteynerlarni yig'ing va ishga tushiring:

   ```
   docker compose up -d --build --wait
   ```

3. Saytni oching: http://localhost:8200

4. Administrator yarating:

   ```
   docker exec -it -u dev ai-kurs-site php artisan admin:create
   ```

`APP_KEY` ni almashtirmang: bazadagi API kalitlar shu bilan shifrlangan.

## Papkalar

- `app` saytning kodi
- `docker` konteyner sozlamalari
- `compose.yaml` sayt, baza va baza panellari

## Repoda yo'q narsalar

Parollar (`.env`), baza, yuklangan fayllar va tayyorlangan videolar faqat kompyuterda saqlanadi.
