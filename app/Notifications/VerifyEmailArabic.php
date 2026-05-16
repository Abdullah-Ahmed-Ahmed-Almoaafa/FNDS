<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailArabic extends VerifyEmail
{
    use Queueable;

    /**
     * Build the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('تأكيد عنوان البريد الإلكتروني - FNDS')
            ->greeting('مرحباً!')
            ->line('شكراً لتسجيلك في نظام FNDS!')
            ->line('الرجاء النقر على الزر أدناه لتأكيد عنوان بريدك الإلكتروني.')
            ->action('تأكيد البريد الإلكتروني', $verificationUrl)
            ->line('إذا لم تقم بإنشاء حساب، فلا داعي لاتخاذ أي إجراء.')
            ->salutation('مع التحيات، فريق FNDS');
    }
}