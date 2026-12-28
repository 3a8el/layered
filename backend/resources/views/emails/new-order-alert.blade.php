@extends('emails.layout')

@section('subject', 'New Layered order')

@section('content')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#F48486; font-size:26px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:10px;">
@include('emails.title', ['title' => 'new-order'])
</td>
</tr>
<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; line-height:1.6; padding-bottom:16px;">
<strong>{{ $order->order_number }}</strong><br>{{ $order->delivery_date->format('l, F j') }} &middot; {{ $order->delivery_time_slot }}
</td>
</tr>
<tr>
<td style="background-color:#FCECC5; border-radius:20px; padding:24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
@foreach ($order->items as $item)
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">{{ $item->product_name }} &times;{{ $item->quantity }}</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">EGP {{ number_format($item->line_total) }}</td>
</tr>
@endforeach
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">Delivery</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">{{ $order->shipping_fee ? 'EGP '.number_format($order->shipping_fee) : 'Free (minis)' }}</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">Total</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">EGP {{ number_format($order->total) }}</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">50% deposit</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">EGP {{ number_format($deposit) }}</td>
</tr>
</table>
</td>
</tr>
<tr><td style="height:20px; line-height:20px;">&nbsp;</td></tr>
<tr>
<td align="left" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; line-height:1.6; padding-bottom:16px;">
<strong>{{ $order->delivery_name }}</strong><br><a href="tel:{{ $order->delivery_phone }}" style="color:#6E142A;">{{ $order->delivery_phone }}</a> &middot; <a href="https://wa.me/{{ $phoneDigits }}" style="color:#6E142A;">WhatsApp</a><br>{{ $order->delivery_email }}<br><br><strong>{{ $order->delivery_neighborhood }}</strong><br>{{ $order->delivery_full_address }}
</td>
</tr>
<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; padding:6px 0 8px;">
<a href="{{ $dashboardUrl }}" style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; font-weight:700; color:#6E142A; text-decoration:none;">Open in the dashboard</a>
</td>
</tr>

</table>
@endsection
