@extends('emails.layout')

@section('content')
    <p style="margin:0 0 8px;color:#1f4bff;font-size:11px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase">{{ __('SECURITATE CONT') }}</p>
    <h1 style="margin:0 0 14px;font-size:25px;line-height:1.25;letter-spacing:-0.5px">{{ __('Codul tău de autentificare') }}</h1>
    <p style="margin:0 0 22px;font-size:15px;line-height:1.6">{{ __('Salut, :name. Folosește acest cod ca să intri în cont:', ['name' => $name]) }}</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#f3f4f6">
        <tr>
            <td align="center" style="padding:20px 12px;border-left:3px solid #1f4bff;color:#0b0b0b;font-size:34px;font-weight:bold;letter-spacing:9px">{{ $code }}</td>
        </tr>
    </table>
    <p style="margin:20px 0 0;font-size:13px;line-height:1.6;color:#66665f">
        {{ __('Codul expiră în :minutes minute. Dacă nu tu ai încercat să intri în cont, ignoră acest email și schimbă-ți parola.', ['minutes' => $minutes]) }}
    </p>
@endsection
