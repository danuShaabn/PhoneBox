@extends('emails.layout')

@section('content')
    <p style="margin:0 0 8px;color:#1f4bff;font-size:11px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase">{{ __('COMANDĂ NOUĂ') }}</p>
    <h1 style="margin:0 0 12px;font-size:25px;line-height:1.25;letter-spacing:-0.5px">{{ __('Comanda #:id a fost plasată', ['id' => $order->id]) }}</h1>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.6">{{ __('Mulțumim, :name. Te sunăm în curând pentru confirmare.', ['name' => $order->customer_name]) }}</p>
    <p style="margin:0 0 10px;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#66665f">{{ __('Comandă') }}</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;font-size:14px;line-height:1.5">
        @foreach ($order->items as $item)
            <tr>
                <td style="padding:11px 8px 11px 0;border-bottom:1px solid #e8e8e3">{{ $item->product_name }} <span style="color:#66665f">× {{ $item->quantity }}</span></td>
                <td align="right" style="padding:11px 0;border-bottom:1px solid #e8e8e3;white-space:nowrap">{{ number_format($item->price * $item->quantity, 0, ',', '.') }} {{ __('lei') }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="padding:16px 8px 4px 0;font-size:15px;font-weight:bold">{{ __('Total') }}</td>
            <td align="right" style="padding:16px 0 4px;font-size:17px;font-weight:bold;white-space:nowrap">{{ number_format($order->total, 0, ',', '.') }} {{ __('lei') }}</td>
        </tr>
    </table>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#f3f4f6" style="margin-top:22px">
        <tr>
            <td style="padding:14px 16px;border-left:3px solid #1f4bff;font-size:13px;line-height:1.6">
                <strong>{{ __('Livrare') }}</strong><br>
                {{ $order->address }}, {{ $order->city }}<br>
                <span style="color:#66665f">{{ $order->payment_label }}</span>
            </td>
        </tr>
    </table>
@endsection
