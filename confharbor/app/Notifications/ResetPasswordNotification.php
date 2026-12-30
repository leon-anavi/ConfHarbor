<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Set your password'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('Use the button below to set a new password for your account.'))
            ->action(__('Set password'), route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line(__('If you did not expect this message, you can ignore it.'))
            ->salutation(config('app.name'));
    }
}
