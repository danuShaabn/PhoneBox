<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Trimite emailuri cu PHPMailer, prin serverul SMTP al Gmail.
 * Datele de conectare vin din .env (PHPMAILER_*). Dacă lipsesc (de exemplu local),
 * emailul nu se trimite, ci se scrie în storage/logs/laravel.log.
 */
class Mailer
{
    /**
     * @param  string  $view  șablonul Blade din resources/views/emails
     * @param  array<string, mixed>  $data  datele pentru șablon ({{ }} le escapează automat)
     */
    public function send(string $to, string $subject, string $view, array $data = []): bool
    {
        $html = view("emails.{$view}", $data)->render();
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
}
