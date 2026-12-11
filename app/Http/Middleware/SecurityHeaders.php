<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headere de securitate pe toate paginile.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // browserul nu „ghicește” tipul fișierelor (un .jpg nu poate fi rulat ca script)
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // site-ul nu poate fi pus într-un iframe pe alt site (protecție clickjacking)
        $response->headers->set('X-Frame-Options', 'DENY');
        // alte site-uri nu văd adresa completă de la noi (de exemplu /comenzi/12)
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // nu folosim camera, microfonul sau locația
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
