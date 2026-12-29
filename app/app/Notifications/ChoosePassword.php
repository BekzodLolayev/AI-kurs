<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ChoosePassword extends ResetPassword implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.password.subject'))
            ->greeting(__('mail.greeting'))
            ->line(__('mail.password.text', ['minutes' => config('auth.passwords.users.expire')]))
            ->action(__('mail.password.action'), $url)
            ->line(__('mail.password.ignore'))
            ->salutation(config('app.name'));
    }
}
