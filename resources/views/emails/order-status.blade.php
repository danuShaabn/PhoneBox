@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:24px">{{ __('Comanda #:id: :status', ['id' => $order->id, 'status' => $order->status_label]) }}</h1>
    <p style="margin:0">{{ __('Statusul comenzii tale s-a schimbat în „:status”.', ['status' => $order->status_label]) }}</p>
@endsection
