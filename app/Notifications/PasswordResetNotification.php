<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetNotification extends Notification
{
    use Queueable;

    protected string $token;
    protected string $url;
    protected bool $esInvitacion;

    public function __construct(string $token, string $url, bool $esInvitacion = false)
    {
        $this->token = $token;
        $this->url = $url;
        $this->esInvitacion = $esInvitacion;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->esInvitacion
                ? 'Establecé tu contraseña | VentaNexo'
                : 'Restablecer contraseña | VentaNexo')
            ->view('emails.password-reset', [
                'url' => $this->url,
                'esInvitacion' => $this->esInvitacion,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}
