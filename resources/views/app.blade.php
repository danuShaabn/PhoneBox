<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/icon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="theme-color" content="#fafaf7" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#0a0a0a" media="(prefers-color-scheme: dark)">

        {{-- aplică tema (light / dark / system) înainte de afișare, ca să nu clipească pagina --}}
        <script>
            (function () {
                var appearance = 'system';
                try { appearance = localStorage.getItem('appearance') || 'system'; } catch (e) {}
                var dark = appearance === 'dark' ||
                    (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'PhoneBox') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        {{--
            Ecranul de încărcare de la intrarea pe site (o singură dată pe sesiune).
            E scris aici, nu în Vue, ca să apară imediat, înainte să se încarce JavaScript-ul.
            Se închide singur după încărcare sau la click / orice tastă.
        --}}
        <div id="splash" role="status" aria-live="polite">
            <div class="splash-inner">
                <svg class="splash-mark" viewBox="0 0 64 64" aria-hidden="true">
                    <!-- telefonul nu trece de marginea de jos a cutiei cât timp urcă -->
                    <clipPath id="splash-clip"><rect width="64" height="55" /></clipPath>
                    <rect class="splash-tile" x="3" y="3" width="58" height="58" rx="16" />
                    <polygon class="splash-flap splash-flap-left" points="16,38 8,30 21,30 25,38" />
                    <polygon class="splash-flap splash-flap-right" points="48,38 56,30 43,30 39,38" />
                    <g clip-path="url(#splash-clip)">
                        <g class="splash-phone">
                            <rect x="23" y="9" width="18" height="34" rx="4" fill="#fafaf7" />
                            <rect x="29" y="12.5" width="6" height="2.4" rx="1.2" fill="#1f4bff" />
                        </g>
                    </g>
                    <rect class="splash-box" x="16" y="38" width="32" height="17" rx="2.5" />
                </svg>
                <p class="splash-name">Phone<span>Box</span></p>
                <div class="splash-bar"><span id="splash-progress"></span></div>
                <p class="splash-hint">{{ __('Se încarcă magazinul · apasă oriunde ca să intri') }}</p>
            </div>
        </div>
        <script>
            (function () {
                var splash = document.getElementById('splash');
                var seen = false;
                try { seen = sessionStorage.getItem('splash-seen') === '1'; } catch (e) {}

                if (seen) {
                    splash.remove();
                    return;
                }

                var progress = document.getElementById('splash-progress');
                var started = Date.now();
                var closed = false;

                // bara crește singură până la 90%, apoi la 100% când pagina e gata
                var value = 0;
                var timer = setInterval(function () {
                    value = Math.min(90, value + (90 - value) * 0.12);
                    progress.style.transform = 'scaleX(' + value / 100 + ')';
                }, 80);

                function close() {
                    if (closed) return;
                    closed = true;
                    clearInterval(timer);
                    progress.style.transform = 'scaleX(1)';
                    try { sessionStorage.setItem('splash-seen', '1'); } catch (e) {}
                    splash.classList.add('splash-done');
                    setTimeout(function () { splash.remove(); }, 450);
                }

                // interactiv: semnul se înclină ușor după mouse / deget
                splash.addEventListener('pointermove', function (event) {
                    var x = event.clientX / window.innerWidth - 0.5;
                    var y = event.clientY / window.innerHeight - 0.5;
                    splash.style.setProperty('--tilt-x', (y * -16) + 'deg');
                    splash.style.setProperty('--tilt-y', (x * 16) + 'deg');
                });
                splash.addEventListener('click', close);
                window.addEventListener('keydown', close, { once: true });

                // se închide când pagina s-a încărcat, dar rămâne cel puțin 0,9 s (să se vadă animația)
                window.addEventListener('load', function () {
                    setTimeout(close, Math.max(0, 900 - (Date.now() - started)));
                });
                // plasă de siguranță: nu ținem niciodată utilizatorul mai mult de 4 s
                setTimeout(close, 4000);
            })();
        </script>

        <x-inertia::app />
    </body>
</html>
