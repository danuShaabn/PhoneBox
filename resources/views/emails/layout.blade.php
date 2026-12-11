{{-- Șablonul comun al emailurilor. {{ }} escapează tot: textul utilizatorului rămâne text. --}}
<!doctype html>
<html lang="ro">
<body style="margin:0;padding:24px;background:#fafaf7;font-family:Arial,Helvetica,sans-serif;color:#0b0b0b">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;padding:32px;border-top:3px solid #0b0b0b">
        <p style="margin:0 0 24px;font-size:20px;font-weight:bold">Phone<span style="color:#1f4bff">Box</span></p>
        @yield('content')
        <p style="margin:32px 0 0;font-size:12px;color:#66665f">
            Primești acest email pentru că ai un cont PhoneBox.
            Notificările despre comenzi se pot opri din pagina Profilul meu.
        </p>
    </div>
</body>
</html>
