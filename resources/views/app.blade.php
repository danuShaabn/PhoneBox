<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <link rel="icon" href="/icon.svg" type="image/svg+xml">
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
                <svg class="splash-mark" viewBox="0 0 32 32" aria-hidden="true">
                    <rect class="splash-phone" x="10" y="2" width="12" height="22" rx="2.5" />
                    <rect class="splash-speaker" x="14" y="4.5" width="4" height="1.5" rx="0.75" />
                    <rect class="splash-box" x="3" y="15" width="26" height="15" rx="1" />
                    <rect class="splash-lid" x="3" y="19" width="26" height="1.25" />
                </svg>
                <p class="splash-name">PhoneBox</p>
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
