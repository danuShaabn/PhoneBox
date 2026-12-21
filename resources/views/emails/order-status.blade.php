@extends('emails.layout')

@section('content')
    <p style="margin:0 0 8px;color:#1f4bff;font-size:11px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase">{{ __('ACTUALIZARE COMANDĂ') }}</p>
    <h1 style="margin:0 0 20px;font-size:25px;line-height:1.25;letter-spacing:-0.5px">{{ __('Comanda #:id: :status', ['id' => $order->id, 'status' => $order->status_label]) }}</h1>
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" bgcolor="#f3f4f6">
        <tr>
            <td style="padding:10px 14px;border-left:3px solid #1f4bff;font-size:15px;font-weight:bold">{{ $order->status_label }}</td>
        </tr>
    </table>
    <p style="margin:20px 0 0;font-size:15px;line-height:1.6">{{ __('Statusul comenzii tale s-a schimbat în „:status”.', ['status' => $order->status_label]) }}</p>
@endsection
