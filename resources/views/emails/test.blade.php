@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:24px">{{ __('Notificările merg') }}</h1>
    <p style="margin:0">{{ __('Salut, :name. De acum primești pe această adresă emailurile despre comenzi.', ['name' => $name]) }}</p>
@endsection
