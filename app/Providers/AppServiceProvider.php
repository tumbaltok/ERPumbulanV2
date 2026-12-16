<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $logoPath = public_path('images/iconfav.png');
            $logoCid = 'logo-umbulan@portal.umbulan.local';
            $embedLogo = file_exists($logoPath) && $this->shouldEmbedEmailImage();
            $logoUrl = $embedLogo
                ? 'cid:'.$logoCid
                : (file_exists($logoPath) ? asset('images/iconfav.png') : null);

            $mail = (new MailMessage)
                ->subject('Verifikasi Alamat Email - PT. Meta Adhya Tirta Umbulan')
                ->view('emails.verify-email', [
                    'user' => $notifiable,
                    'verificationUrl' => $url,
                    'logoUrl' => $logoUrl,
                ]);

            if ($embedLogo) {
                $mail->withSymfonyMessage(function (Email $message) use ($logoPath, $logoCid): void {
                    $message->addPart(
                        DataPart::fromPath($logoPath, 'logo-umbulan.png', 'image/png')
                            ->asInline()
                            ->setContentId($logoCid)
                    );
                });
            }

            return $mail;
        });
    }

    /**
     * Embed inline logo images when APP_URL is not publicly reachable over HTTPS.
     */
    private function shouldEmbedEmailImage(): bool
    {
        $appUrl = (string) config('app.url', '');
        $scheme = strtolower((string) parse_url($appUrl, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($appUrl, PHP_URL_HOST));

        if ($scheme !== 'https' || $host === '') {
            return true;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        return str_ends_with($host, '.local') || str_ends_with($host, '.test');
    }
}
