@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:24px">Codul tău de autentificare</h1>
    <p style="margin:0 0 16px">Salut, {{ $name }}. Folosește acest cod ca să intri în cont:</p>
    <p style="margin:0 0 16px;font-size:36px;font-weight:bold;letter-spacing:8px">{{ $code }}</p>
    <p style="margin:0;color:#66665f">
        Codul expiră în {{ $minutes }} minute. Dacă nu tu ai încercat să intri în cont,
        ignoră acest email și schimbă-ți parola.
    </p>
@endsection
