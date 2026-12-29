<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f7ff">
    {{-- Brauzer belgini uzoq saqlaydi: rasm o'zgarsa, v raqamini oshiring (config/moonshine.php da ham). --}}
    <link rel="icon" href="/favicon.ico?v=2" sizes="32x32">
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
    {{-- Tungi rejimda sahifa ochilayotganda oq fon ko'rinib ketmasligi uchun shu yerda. --}}
    <script>
        (function () {
            var mode;
            try { mode = localStorage.getItem('mavzu'); } catch (e) {}
            // Tanlov qilinmagan bo'lsa, qurilmaning rejimi (resources/js/theme.ts bilan bir xil).
            if (mode === 'dark' || (mode !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
                document.querySelector('meta[name="theme-color"]').content = '#040a24';
            }
        })();
    </script>
    @vite('resources/js/app.ts')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
