<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    /**
     * Build the mail representation of the notification.
     *
     * Memakai template CampusSpace berbahasa Indonesia, tetapi tetap
     * memanfaatkan pembuatan tautan bertanda tangan dari Laravel.
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi email CampusSpace Anda')
            ->view('emails.verify-email', [
                'recipientName' => $notifiable->name,
                'recipientEmail' => $notifiable->getEmailForVerification(),
                'verificationUrl' => $this->verificationUrl($notifiable),
                'expiresInMinutes' => (int) config('auth.verification.expire', 60),
            ]);
    }
}
