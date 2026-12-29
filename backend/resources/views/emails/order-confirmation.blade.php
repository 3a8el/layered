@extends('emails.layout')

@section('subject', 'Almost There! Your Layered order')

@section('content')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; padding-bottom:8px;">
{{ __('Hi :name,', ['name' => $order->user->first_name]) }}
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#F48486; font-size:26px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:10px;">
@include('emails.title', ['title' => 'almost-there'])
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; line-height:1.6; padding-bottom:6px;">
{{ __('Transfer your 50% deposit and your Layered is officially on its way.') }}<br>{{ __('Made fresh, just for you.') }}
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:13px; font-weight:700; padding-bottom:20px;">
{{ __('Order number:') }} <span dir="ltr">{{ $order->order_number }}</span>
</td>
</tr>

{{-- PILLS --}}
<tr>
<td align="center" style="padding-bottom:10px;">
<a href="{{ $instapayLink }}" style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; font-weight:700; color:#6E142A; text-decoration:none;">
{{ __('Pay via InstaPay') }} {!! app()->isLocale('ar') ? '&larr;' : '&rarr;' !!}
</a>
</td>
</tr>
<tr>
<td align="center" style="padding-bottom:10px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; color:#6E142A;">
<strong>{{ __('Amount due now:') }}</strong> {{ __('EGP :amount', ['amount' => number_format($amountDueNow)]) }}
</div>
</td>
</tr>
<tr>
<td align="center" style="padding-bottom:10px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; color:#6E142A;">
<strong>{{ __('Total order amount:') }}</strong> {{ __('EGP :amount', ['amount' => number_format($order->total)]) }}
</div>
</td>
</tr>
<tr>
<td align="center" style="padding-bottom:28px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; color:#6E142A;">
{{ __('Send receipt on') }} <a href="{{ $whatsappLink }}" style="color:#6E142A; text-decoration:underline;">{{ __('WhatsApp') }}</a>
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
{{ $item->displayName() }} &times;{{ $item->quantity }}
</td>
<td align="{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:10px;">
{{ __('EGP :amount', ['amount' => number_format($item->line_total)]) }}
</td>
</tr>
@endforeach
<tr>
<td colspan="2" style="border-top:1px solid rgba(110,20,42,0.2); padding-top:14px;"></td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">{{ __('Subtotal') }}</td>
<td align="{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">{{ __('EGP :amount', ['amount' => number_format($order->subtotal)]) }}</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">{{ __('Delivery') }}</td>
<td align="{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">{{ $order->shipping_fee ? __('EGP :amount', ['amount' => number_format($order->shipping_fee)]) : __('Free, on mama') }}</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; font-weight:800; text-transform:uppercase; padding-top:4px;">{{ __('Total') }}</td>
<td align="{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; font-weight:800; padding-top:4px;">{{ __('EGP :amount', ['amount' => number_format($order->total)]) }}</td>
</tr>
<tr>
<td colspan="2" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:rgba(110,20,42,0.7); font-size:12px; line-height:1.5; padding-top:16px;">
@if ($order->items->every(fn ($item) => $item->product?->size === 'mini'))
{{ __('Every mini arrives in its own box, just for you.') }}
@else
{{ __('Every tray arrives in The Full Table — tray, cutter, plates, and spoons. Nothing missing.') }}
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
{{ $order->delivery_full_address }}@if($order->delivery_neighborhood){{ app()->isLocale('ar') ? '،' : ',' }} {{ __($order->delivery_neighborhood) }}@endif
</td>
</tr>
<tr>
<td style="padding-bottom:14px;">
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:10px 18px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:13px; color:#6E142A; margin-{{ app()->isLocale('ar') ? 'left' : 'right' }}:8px;">
{{ app()->isLocale('ar') ? \App\Support\Arabic::date($order->delivery_date) : $order->delivery_date->format('d/m/Y') }}
</div>
<div style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:10px 18px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:13px; color:#6E142A;">
{{ app()->isLocale('ar') ? \App\Support\Arabic::timeSlot($order->delivery_time_slot) : $order->delivery_time_slot }}
</div>
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px;">
{{ __('Payment:') }} {{ __($order->payment_method === 'instapay' ? 'InstaPay' : ucfirst($order->payment_method)) }}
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
{{ __('Thank you for trusting us with your Thursday table.') }}
</td>
</tr>

</table>
@endsection
