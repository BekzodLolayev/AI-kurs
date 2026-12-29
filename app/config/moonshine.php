<?php

use App\Http\Middleware\EnsurePanelAccess;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\MoonShine\Layouts\PanelLayout;
use App\MoonShine\Pages\Dashboard;
use App\MoonShine\Palettes\NetworkPalette;
use App\MoonShine\RejectLearnerLogin;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use MoonShine\Laravel\Http\Middleware\Authenticate;
use MoonShine\Laravel\Pages\ErrorPage;
use MoonShine\Laravel\Pages\LoginPage;
use MoonShine\Laravel\Pages\ProfilePage;

// Bu yerda faqat o'zgartirilgan sozlamalar turadi, qolganlari paketning o'zidan olinadi.
return [
    'title' => env('APP_NAME', 'AI Kurs'),
    'logo' => '/logo.svg',
    'logo_small' => '/favicon.svg',
    'favicons' => [
        'apple-touch' => '/apple-touch-icon.png?v=2',
        '32' => '/favicon.svg?v=2',
        '16' => '/favicon.svg?v=2',
        'safari-pinned-tab' => '/favicon.svg?v=2',
    ],

    // Foydalanuvchilar bitta umumiy users jadvalida, MoonShine jadvallari kerak emas.
    'use_migrations' => false,
    'use_notifications' => false,
    'use_database_notifications' => false,

    // Matn bazada qanday yozilgan bo'lsa shunday turadi ("O'zbek" -> "O&#039;zbek" bo'lib qolmaydi),
    // HTML belgilarini zararsizlantirish chiqarish paytida bajariladi.
    'escapes' => [
        'label' => true,
        'hint' => true,
        'prefix' => true,
        'suffix' => true,
        'before_render' => true,
        'after_render' => true,
        'value' => true,
        'value_on_apply' => false,
    ],

    'auth' => [
        'enabled' => true,
        'guard' => 'moonshine',
        'model' => User::class,
        'middleware' => [Authenticate::class, EnsurePanelAccess::class],
        'pipelines' => [RejectLearnerLogin::class],
    ],

    'user_fields' => [
        'username' => 'email',
        'password' => 'password',
        'name' => 'name',
        'avatar' => '',
    ],

    'layout' => PanelLayout::class,
    'palette' => NetworkPalette::class,

    'pages' => [
        'dashboard' => Dashboard::class,
        'profile' => ProfilePage::class,
        'login' => LoginPage::class,
        'error' => ErrorPage::class,
    ],

    'locale' => 'uz',
    // Sayt va panel tillari. Yangi til: lang/ va resources/js/lang ichiga tarjima ham qo'shiladi.
    'locales' => ['uz' => "O'zbekcha", 'ru' => 'Русский', 'en' => 'English'],
    'locale_key' => '_lang',

    // Paketdagi ro'yxatdan farqi: oxirida ChangeLocale o'rniga SetLocale.
    'middleware' => [
        ConvertEmptyStringsToNull::class,
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        AuthenticateSession::class,
        ShareErrorsFromSession::class,
        VerifyCsrfToken::class,
        SubstituteBindings::class,
        SetLocale::class,
    ],
];
