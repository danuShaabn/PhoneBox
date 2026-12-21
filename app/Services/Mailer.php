<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Traits\Localizable;
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Trimite emailuri cu PHPMailer, prin serverul SMTP al Gmail.
 * Datele de conectare vin din .env (PHPMAILER_*). Dacă lipsesc (de exemplu local),
 * emailul nu se trimite, ci se scrie în storage/logs/laravel.log.
 */
class Mailer
{
    use Localizable;

    /**
     * Trimite unui utilizator, în limba LUI (nu a celui care declanșează emailul,
     * de exemplu adminul care schimbă statusul comenzii).
     *
     * @param  array<string, mixed>  $replace  valorile pentru subiect (:id, :status...); o funcție
     *                                         e apelată abia în limba utilizatorului (de exemplu un status tradus)
     * @param  'two-factor'|'order-placed'|'order-status'|'test'  $view
     * @param  array<string, mixed>  $data
     */
    public function sendTo(User $user, string $subject, array $replace, string $view, array $data = []): bool
    {
        return $this->withLocale($user->locale ?: app()->getLocale(), fn () => $this->send(
            $user->notificationAddress(),
            __($subject, array_map(fn ($value) => $value instanceof \Closure ? $value() : $value, $replace)),
            $view,
            $data,
        ));
    }

    /**
     * @param  string  $view  șablonul Blade din resources/views/emails
     * @param  array<string, mixed>  $data  datele pentru șablon ({{ }} le escapează automat)
     * @param  'two-factor'|'order-placed'|'order-status'|'test'  $view
     */
    public function send(string $to, string $subject, string $view, array $data = []): bool
    {
        $html = view($this->template($view), $data)->render();
        // varianta text simplu, pentru programele de email fără HTML
        $text = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/p>/i', "\n", $html))));

        $config = config('services.phpmailer');

        if (empty($config['username'])) {
            Log::info("Email (netrimis, PHPMailer nu e configurat) către {$to}: {$subject}\n{$text}");

            return true;
        }

        $mail = new PHPMailer(true); // true = aruncă excepții la erori

        try {
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->Port = $config['port'];
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            $mail->setFrom($config['username'], $config['from_name']);
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text;

            return $mail->send();
        } catch (MailerException $exception) {
            // nu oprim aplicația dacă emailul nu pleacă; doar notăm problema
            Log::error("PHPMailer: emailul către {$to} nu a fost trimis: {$mail->ErrorInfo}");

            return false;
        }
    }

    /**
     * @return 'emails.two-factor'|'emails.order-placed'|'emails.order-status'|'emails.test'
     */
    private function template(string $view): string
    {
        return match ($view) {
            'two-factor' => 'emails.two-factor',
            'order-placed' => 'emails.order-placed',
            'order-status' => 'emails.order-status',
            'test' => 'emails.test',
            default => throw new \InvalidArgumentException("Unknown email template [{$view}]."),
        };
    }
}
