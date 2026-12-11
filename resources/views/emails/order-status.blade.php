@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:24px">Comanda #{{ $order->id }}: {{ $order->status_label }}</h1>
    <p style="margin:0">Statusul comenzii tale s-a schimbat în „{{ $order->status_label }}”.</p>
@endsection
