<?php

namespace App\Notifications;

use App\Support\ReservationMessaging;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyCustomerEmail extends VerifyEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    public array $backoff = [30, 120, 300];

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $channel === 'mail' && ! $notifiable->hasVerifiedEmail()
            && app(ReservationMessaging::class)->allowed($notifiable->getEmailForVerification());
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi Email Grand Senyum')
            ->line('Verifikasi alamat email akun Grand Senyum Anda untuk membuka riwayat reservasi dan pengajuan paket.')
            ->action('Verifikasi Email Saya', $url)
            ->line('Tautan berlaku selama 60 menit. Jika Anda tidak membuat akun, abaikan email ini.');
    }
}
