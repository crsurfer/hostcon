<?php

namespace App\Notifications;

use Aws\Ses\SesClient;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Symfony\Component\Mailer\Bridge\Postmark\Transport\PostmarkTransportFactory;

final class RecoverPassword extends ResetPassword
{
    public static function available(): bool
    {
        $sender = (string) config('mail.from.address');
        $mailer = config('mail.mailers.'.config('mail.default'));
        if (! filter_var($sender, FILTER_VALIDATE_EMAIL) || str_ends_with($sender, '@example.com')
            || parse_url(config('app.url'), PHP_URL_SCHEME) !== 'https') {
            return false;
        }

        return match ($mailer['transport'] ?? null) {
            'smtp' => filled($mailer['url'] ?? null) || (filled($mailer['host'] ?? null)
                && ! in_array($mailer['host'], ['127.0.0.1', 'localhost', '::1'], true) && filled($mailer['port'] ?? null)),
            'sendmail' => is_executable(explode(' ', (string) ($mailer['path'] ?? ''))[0]),
            'ses' => class_exists(SesClient::class) && filled(config('services.ses.region')),
            'postmark' => class_exists(PostmarkTransportFactory::class)
                && filled(config('services.postmark.key')),
            'resend' => class_exists(\Resend::class) && filled(config('services.resend.key')),
            default => false,
        };
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $url = rtrim(config('app.url'), '/').route('password.reset', ['token' => $this->token], false);

        return (new MailMessage)
            ->subject(__('Restablecer contraseña').' · Hostino')
            ->greeting(__('Recuperá tu cuenta'))
            ->line(__('El enlace vence en :minutes minutos. Si no lo pediste, ignorá este correo.', [
                'minutes' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]))
            ->action(__('Restablecer contraseña'), $url)
            ->salutation('Hostino');
    }
}
