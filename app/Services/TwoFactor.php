<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Autentificarea în doi pași prin email: după parola corectă trimitem un cod de 6 cifre.
 * Codul se păstrează doar ca hash (ca o parolă), expiră și are un număr limitat de încercări.
 */
class TwoFactor
{
    public const MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private Mailer $mailer) {}

    public function sendCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'two_factor_code' => Hash::make($code),
            'two_factor_expires_at' => now()->addMinutes(self::MINUTES),
            'two_factor_attempts' => 0,
        ])->save();

        // codul merge mereu la emailul contului (nu la adresa de notificări)
        $this->mailer->send($user->email, __('Codul tău PhoneBox: :code', ['code' => $code]), 'two-factor', [
            'name' => $user->name,
            'code' => $code,
            'minutes' => self::MINUTES,
        ]);
    }

    /**
     * Verifică un cod. Întoarce null dacă e corect, altfel mesajul de eroare.
     */
    public function verify(User $user, string $code): ?string
    {
        if (! $user->two_factor_code || ! $user->two_factor_expires_at?->isFuture()) {
            return __('Codul a expirat. Cere un cod nou.');
        }

        if ($user->two_factor_attempts >= self::MAX_ATTEMPTS) {
            return __('Prea multe coduri greșite. Cere un cod nou.');
        }

        if (! Hash::check($code, $user->two_factor_code)) {
            $user->increment('two_factor_attempts');
            $left = self::MAX_ATTEMPTS - $user->two_factor_attempts;

            return $left > 0
                ? trans_choice('Codul nu e corect. Mai ai :count încercare.|Codul nu e corect. Mai ai :count încercări.', $left)
                : __('Prea multe coduri greșite. Cere un cod nou.');
        }

        // codul a fost folosit: îl ștergem, ca să nu mai poată fi folosit a doua oară
        $user->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
            'two_factor_attempts' => 0,
        ])->save();

        return null;
    }
}
