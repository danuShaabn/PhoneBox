{{-- Șablonul comun al emailurilor. {{ }} escapează tot: textul utilizatorului rămâne text. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:24px;background:#fafaf7;font-family:Arial,Helvetica,sans-serif;color:#0b0b0b">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;padding:32px;border-top:3px solid #0b0b0b">
        <p style="margin:0 0 24px;font-size:20px;font-weight:bold"><svg width="22" height="22" viewBox="0 0 32 32" style="vertical-align:-4px;margin-right:6px"><rect x="10" y="2" width="12" height="22" rx="2.5" fill="#1f4bff"/><rect x="14" y="4.5" width="4" height="1.5" rx="0.75" fill="#ffffff"/><rect x="3" y="15" width="26" height="15" rx="1" fill="#0b0b0b"/><rect x="3" y="19" width="26" height="1.25" fill="#ffffff"/></svg>PhoneBox</p>
        @yield('content')
        <p style="margin:32px 0 0;font-size:12px;color:#66665f">
            {{ __('Primești acest email pentru că ai un cont PhoneBox. Notificările despre comenzi se pot opri din pagina Profilul meu.') }}
        </p>
    </div>
</body>
</html>
