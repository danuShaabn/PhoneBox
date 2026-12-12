@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:24px">{{ __('Comanda #:id a fost plasată', ['id' => $order->id]) }}</h1>
    <p style="margin:0 0 16px">{{ __('Mulțumim, :name. Te sunăm în curând pentru confirmare.', ['name' => $order->customer_name]) }}</p>
    <table style="width:100%;border-collapse:collapse;font-size:14px">
        @foreach ($order->items as $item)
            <tr>
                <td style="padding:6px 0;border-bottom:1px solid #eee">{{ $item->product_name }} × {{ $item->quantity }}</td>
                <td style="padding:6px 0;border-bottom:1px solid #eee;text-align:right">{{ number_format($item->price * $item->quantity, 0, ',', '.') }} {{ __('lei') }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="padding:10px 0;font-weight:bold">{{ __('Total') }}</td>
            <td style="padding:10px 0;font-weight:bold;text-align:right">{{ number_format($order->total, 0, ',', '.') }} {{ __('lei') }}</td>
        </tr>
    </table>
    <p style="margin:16px 0 0;color:#66665f">{{ __('Livrare') }}: {{ $order->address }}, {{ $order->city }} · {{ $order->payment_label }}</p>
@endsection
