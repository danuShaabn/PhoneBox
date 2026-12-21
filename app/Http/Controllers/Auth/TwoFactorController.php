<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pasul 2 al login-ului: codul primit pe email.
 */
class TwoFactorController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactor', [
            // arătăm doar o parte din email: i***@gmail.com
            'email' => preg_replace('/(?<=^.).*(?=@)/', '***', $user->email),
            'minutes' => TwoFactor::MINUTES,
        ]);
    }

    public function store(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login')->with('error', __('Sesiunea de login a expirat. Intră din nou.'));
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => __('Scrie codul primit pe email.'),
            'code.digits' => __('Codul are 6 cifre.'),
        ]);

        $error = $twoFactor->verify($user, $data['code']);

        if ($error) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        $remember = $request->session()->pull('two_factor')['remember'] ?? false;

        Auth::login($user, $remember);
        $request->session()->regenerate(); // ID nou de sesiune după login

        return redirect()->intended('/');
    }

    /** Trimite un cod nou (cel mult o dată pe minut). */
    public function resend(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $key = 'two-factor-resend:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return back()->with('error', __('Poți cere un cod nou peste :seconds secunde.', ['seconds' => RateLimiter::availableIn($key)]));
        }

        RateLimiter::hit($key, 60);
        $twoFactor->sendCode($user);

        return back()->with('success', __('Ți-am trimis un cod nou pe email.'));
    }

    /** Utilizatorul care a trecut de pasul 1 (parola), păstrat în sesiune. */
    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('two_factor.user_id');

        return is_int($userId) || is_string($userId)
            ? User::query()->whereKey($userId)->first()
            : null;
    }
}
