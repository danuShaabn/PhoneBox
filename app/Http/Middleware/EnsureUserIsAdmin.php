<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Paginile de admin există doar pentru administratori.
 * Pentru oricine altcineva (vizitator sau client) răspundem 404, nu 403 sau „login”:
 * așa nici nu se poate afla că /admin există.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 404);

        $response = $next($request);

        // motoarele de căutare nu indexează paginile de admin
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
