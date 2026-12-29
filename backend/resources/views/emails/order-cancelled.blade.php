@extends('emails.layout')

@section('subject', 'Your Layered order is cancelled')

@section('content')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; padding-bottom:8px;">
{{ __('Hi :name,', ['name' => $firstName]) }}
</td>
</tr>
<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#F48486; font-size:26px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:10px;">
@include('emails.title', ['title' => 'cancelled'])
</td>
</tr>
<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; line-height:1.6; padding-bottom:16px;">
{!! __('Your order :number for :date won\'t be coming out of Mama\'s kitchen.', [
    'number' => '<strong dir="ltr">'.e($order->order_number).'</strong>',
    'date' => app()->isLocale('ar') ? \App\Support\Arabic::date($order->delivery_date) : $order->delivery_date->format('l, F j'),
]) !!}<br>{!! __('If you asked us to cancel, you\'re all set. If this is a surprise, :link and we\'ll look into it.', [
    'link' => '<a href="mailto:hello@layered-eg.com" style="color:#6E142A;">'.e(__('email us')).'</a>',
]) !!}
</td>
</tr>
<tr>
<td style="background-color:#FCECC5; border-radius:20px; padding:24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
@foreach ($order->items as $item)
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">{{ $item->displayName() }} &times;{{ $item->quantity }}</td>
<td align="{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">{{ __('EGP :amount', ['amount' => number_format($item->line_total)]) }}</td>
</tr>
@endforeach
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">{{ __('Delivery') }}</td>
<td align="{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">{{ $order->shipping_fee ? __('EGP :amount', ['amount' => number_format($order->shipping_fee)]) : __('Free, on mama') }}</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; padding-bottom:8px;">{{ __('Total') }}</td>
<td align="{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; font-weight:700; padding-bottom:8px;">{{ __('EGP :amount', ['amount' => number_format($order->total)]) }}</td>
</tr>
</table>
</td>
</tr>
<tr><td style="height:20px; line-height:20px;">&nbsp;</td></tr>
<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; line-height:1.6; padding-bottom:16px;">
<strong>{{ __('Already sent your deposit?') }}</strong> {{ __('We\'ll message you on WhatsApp about it.') }}<br><a href="{{ $refundsUrl }}" style="color:#6E142A;">{{ __('Here\'s how refunds work') }}</a>.
</td>
</tr>
<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; padding:6px 0 20px;">
<a href="{{ $menuUrl }}" style="display:inline-block; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:12px 22px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; font-weight:700; color:#6E142A; text-decoration:none;">{{ __('Back to the menu') }}</a>
</td>
</tr>
<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; line-height:1.6; padding-bottom:16px;">
{{ __('There\'s always another Thursday.') }}
</td>
</tr>

</table>
@endsection
