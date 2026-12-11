<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // vizitatorii trimiși la login, utilizatorii logați trimiși la pagina principală
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');

        // ->middleware('admin') pe rutele de administrare
        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * Răspunsuri clare, în română, pentru erorile pe care le poate vedea utilizatorul
         * (altfel Inertia ar arăta pagina de eroare a Laravel-ului, în engleză).
         */
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            // 419: sesiunea/tokenul CSRF a expirat (pagina a stat deschisă prea mult)
            if ($status === 419) {
                return back()->with('error', 'Sesiunea a expirat. Am reîncărcat pagina; încearcă din nou.');
            }

            // 429: prea multe încercări (de exemplu la login)
            if ($status === 429 && ! $request->isMethod('get')) {
                return back()->with('error', 'Prea multe încercări. Așteaptă un minut și încearcă din nou.');
            }

            // 403 / 404 mereu; 500 / 503 doar în producție (în dezvoltare vrem eroarea reală)
            if (in_array($status, [403, 404], true)
                || (in_array($status, [500, 503], true) && ! app()->hasDebugModeEnabled())) {
                return Inertia::render('Error', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
