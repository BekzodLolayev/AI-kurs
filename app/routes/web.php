<?php

use App\Http\Controllers\AdvisorController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LessonFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Middleware\EnsurePanelAccess;
use App\Http\Middleware\RequireSignIn;
use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;

// Bazaga sig'maydigan raqam xato emas, 404 bersin.
foreach (['lesson', 'quiz', 'file', 'attempt', 'book', 'id'] as $key) {
    Route::pattern($key, '[0-9]{1,15}');
}

Route::get('/', HomeController::class)->name('home');
Route::post('/maslahatchi', AdvisorController::class)->middleware('throttle:12,1')->name('advisor');

Route::middleware('guest:web')->group(function () {
    Route::get('/kirish', [LoginController::class, 'create'])->name('login');
    Route::post('/kirish', [LoginController::class, 'store']);
    Route::get('/royxatdan-otish', [RegisterController::class, 'create'])->name('register');
    Route::post('/royxatdan-otish', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/google', [GoogleController::class, 'redirect'])->middleware('throttle:20,1')->name('google');
    Route::get('/google/qaytish', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('google.callback');
    Route::get('/parolni-tiklash', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/parolni-tiklash', [PasswordResetController::class, 'send'])->middleware('throttle:6,1');
    Route::get('/parolni-tiklash/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/yangi-parol', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::get('/email-tasdiqlash/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:20,1')->name('verification.verify');

Route::middleware('auth:web')->group(function () {
    Route::post('/chiqish', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/email-tasdiqlash', [EmailVerificationController::class, 'show'])->name('verification.notice');
    Route::post('/email-tasdiqlash', [EmailVerificationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/profil', [ProfileController::class, 'update']);
    Route::put('/profil/parol', [ProfileController::class, 'password'])->middleware('throttle:10,1')->name('profile.password');

    Route::middleware('verified')->group(function () {
        Route::get('/mening-kurslarim', [LearningController::class, 'index'])->name('learning.index');
        Route::post('/kurslar/{course}/yozilish', [LearningController::class, 'enroll'])->name('courses.enroll');
        Route::get('/kurslar/{course}/qoshilish', [LearningController::class, 'join'])->name('courses.join');
        Route::get('/kurslar/{course}/davom', [LearningController::class, 'resume'])->name('courses.resume');
        Route::post('/kurslar/{course}/darslar/{lesson}/tugatish', [LessonController::class, 'complete'])->scopeBindings()->name('lessons.complete');
        Route::post('/kurslar/{course}/testlar/{quiz}/boshlash', [QuizController::class, 'start'])->scopeBindings()->name('quizzes.start');
        Route::get('/kurslar/{course}/sertifikat', [CertificateController::class, 'show'])->name('certificates.show');
        Route::post('/kurslar/{course}/sertifikat', [CertificateController::class, 'store'])->name('certificates.store');
        Route::get('/kurslar/{course}/sertifikat/pdf', [CertificateController::class, 'pdf'])->middleware('throttle:30,1')->name('certificates.pdf');
        Route::get('/urinish/{attempt}', [QuizController::class, 'attempt'])->name('attempts.show');
        Route::put('/urinish/{attempt}', [QuizController::class, 'save'])->name('attempts.save');
        Route::post('/urinish/{attempt}', [QuizController::class, 'submit'])->name('attempts.submit');
    });
});

Route::middleware(RequireSignIn::class)->group(function () {
    Route::get('/kurslar', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/kurslar/{course}', [CourseController::class, 'show'])->name('courses.show');

    // Bepul namuna darsni kursga yozilmagan odam, hammasini esa kursni boshqaradigan odam ham ochadi. Ruxsat CoursePath'da tekshiriladi.
    Route::get('/kurslar/{course}/darslar/{lesson}', [LessonController::class, 'show'])->scopeBindings()->name('lessons.show');
    Route::get('/kurslar/{course}/testlar/{quiz}', [QuizController::class, 'show'])->scopeBindings()->name('quizzes.show');
    Route::get('/dars-fayli/{file}', [LessonController::class, 'file'])->name('lesson-files.show');
    Route::get('/dars-fayli/{file}/oqish', [LessonController::class, 'read'])->name('lesson-files.read');
    Route::get('/kitoblar/{book}', BookController::class)->name('books.show');
});

Route::middleware([Authenticate::class, EnsurePanelAccess::class])
    ->get('/admin/dars-fayli/{file}', LessonFileController::class)
    ->name('panel.lesson-files.show');

// Topilmagan sahifa ham tanlangan tilda chiqishi uchun "web" guruhidan o'tadi.
Route::fallback(fn () => abort(404));
