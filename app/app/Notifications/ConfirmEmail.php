<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ConfirmEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.confirm.subject'))
            ->greeting(__('mail.greeting'))
            ->line(__('mail.confirm.text'))
            ->action(__('mail.confirm.action'), $url)
            ->line(__('mail.confirm.ignore'))
            ->salutation(config('app.name'));
    }
}
