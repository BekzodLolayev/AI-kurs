<?php

use App\Advisor\PdfText;
use App\Models\QuizAttempt;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => QuizAttempt::finishExpired())->everyMinute()->name('finish-expired-attempts')->withoutOverlapping(5);
Schedule::call(fn () => PdfText::prepare())->everyFiveMinutes()->name('advisor-texts')->withoutOverlapping(30);
