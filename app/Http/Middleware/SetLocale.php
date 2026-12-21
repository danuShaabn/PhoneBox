<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alege limba pentru fiecare cerere, în ordinea:
 * limba aleasă în sesiune → cookie-ul „locale” → contul utilizatorului →
 * limba browserului (Accept-Language) → română.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(self::resolve($request));

        return $next($request);
    }

    /**
     * Folosită și de paginile de eroare (bootstrap/app.php): un 404 poate apărea
     * înainte ca middleware-ul să ruleze, iar pagina trebuie să fie tot în limba aleasă.
     */
    public static function resolve(Request $request): string
    {
        $supported = array_map('strval', array_keys(config('locales')));

        return collect([
            $request->hasSession() ? $request->session()->get('locale') : null,
            $request->cookie('locale'),
            $request->user()?->locale,
            $request->getPreferredLanguage($supported),
        ])->first(fn ($value) => in_array($value, $supported, true)) ?? $supported[0];
    }
}
