@extends('emails.layout')

@section('subject', 'Almost There! Your Layered order')

@section('content')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; padding-bottom:8px;">
Hi {{ $order->user->first_name }},
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#F48486; font-size:26px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:10px;">
@include('emails.title', ['title' => 'almost-there'])
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; line-height:1.6; padding-bottom:6px;">
Transfer your 50% deposit and your Layered is officially on its way.<br>Made fresh, just for you.
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:13px; font-weight:700; padding-bottom:20px;">
Order number: {{ $order->order_number }}
</td>
</tr>

{{-- PILLS --}}
<tr>
<td align="center" style="padding-bottom:10px;">
<a href="{{ $instapayLink }}" style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; font-weight:700; color:#6E142A; text-decoration:none;">
Pay via InstaPay &rarr;
</a>
</td>
</tr>
<tr>
<td align="center" style="padding-bottom:10px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; color:#6E142A;">
<strong>Amount due now:</strong> EGP {{ number_format($amountDueNow) }}
</div>
</td>
</tr>
<tr>
<td align="center" style="padding-bottom:10px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; color:#6E142A;">
<strong>Total order amount:</strong> EGP {{ number_format($order->total) }}
</div>
</td>
</tr>
<tr>
<td align="center" style="padding-bottom:28px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; color:#6E142A;">
Send receipt on <a href="{{ $whatsappLink }}" style="color:#6E142A; text-decoration:underline;">WhatsApp</a>
</div>
</td>
</tr>

{{-- YOUR ORDER --}}
<tr>
<td style="background-color:#FCECC5; border-radius:20px; padding:24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr>
<td colspan="2" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#F48486; font-size:16px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:14px;">
@include('emails.title', ['title' => 'your-order'])
</td>
</tr>
@foreach ($order->items as $item)
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:10px;">
{{ $item->product_name }} &times;{{ $item->quantity }}
</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:10px;">
EGP {{ number_format($item->line_total) }}
</td>
</tr>
@endforeach
<tr>
<td colspan="2" style="border-top:1px solid rgba(110,20,42,0.2); padding-top:14px;"></td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">Subtotal</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">EGP {{ number_format($order->subtotal) }}</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">Delivery</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">{{ $order->shipping_fee ? 'EGP '.number_format($order->shipping_fee) : 'Free, on mama' }}</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; font-weight:800; text-transform:uppercase; padding-top:4px;">Total</td>
<td align="right" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; font-weight:800; padding-top:4px;">EGP {{ number_format($order->total) }}</td>
</tr>
<tr>
<td colspan="2" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:rgba(110,20,42,0.7); font-size:12px; line-height:1.5; padding-top:16px;">
@if ($order->items->every(fn ($item) => $item->product?->size === 'mini'))
Every mini arrives in its own box, just for you.
@else
Every tray arrives in The Full Table &mdash; tray, cutter, plates, and spoons. Nothing missing.
@endif
</td>
</tr>
</table>
</td>
</tr>

{{-- DELIVERY DETAILS --}}
<tr>
<td style="padding-top:28px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#F48486; font-size:16px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:10px;">
@include('emails.title', ['title' => 'delivery-details'])
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:14px;">
{{ $order->delivery_full_address }}@if($order->delivery_neighborhood), {{ $order->delivery_neighborhood }}@endif
</td>
</tr>
<tr>
<td style="padding-bottom:14px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:10px 18px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:13px; color:#6E142A; margin-right:8px;">
{{ $order->delivery_date->format('d/m/Y') }}
</div>
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:10px 18px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:13px; color:#6E142A;">
{{ $order->delivery_time_slot }}
</div>
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px;">
Payment: {{ ucfirst($order->payment_method) }}
</td>
</tr>
</table>
</td>
</tr>

{{-- BUTTON: only when customer accounts are on (the link goes to the profile page) --}}
@if ($viewOrderUrl)
<tr>
<td align="center" style="padding-top:28px;">
<a href="{{ $viewOrderUrl }}" style="display:inline-block; width:80%; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:16px 0; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; color:#F48486; text-decoration:none; text-align:center;">
View My Order
</a>
</td>
</tr>
@endif

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:13px; padding-top:16px;">
Thank you for trusting us with your Thursday table.
</td>
</tr>

</table>
@endsection
