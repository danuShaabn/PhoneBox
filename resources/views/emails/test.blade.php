@extends('emails.layout')

@section('content')
    <p style="margin:0 0 8px;color:#1f4bff;font-size:11px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase">{{ __('NOTIFICĂRI') }}</p>
    <h1 style="margin:0 0 14px;font-size:25px;line-height:1.25;letter-spacing:-0.5px">{{ __('Notificările merg') }}</h1>
    <p style="margin:0;font-size:15px;line-height:1.6">{{ __('Salut, :name. De acum primești pe această adresă emailurile despre comenzi.', ['name' => $name]) }}</p>
@endsection
