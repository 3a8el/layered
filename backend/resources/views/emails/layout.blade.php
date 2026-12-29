<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('subject', config('app.name'))</title>
{{-- Montserrat shows in mail apps that load web fonts (Apple Mail); the others use their own font. --}}
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;700;800&display=swap" rel="stylesheet">
<style>
@if (app()->isLocale('ar'))
@@font-face { font-family: 'Montserrat'; font-weight: 400 500; src: url('{{ rtrim(config('app.frontend_url'), '/') }}/fonts/Zain-Arabic-Regular.woff2') format('woff2'); unicode-range: U+0600-06FF; }
@@font-face { font-family: 'Montserrat'; font-weight: 600 900; src: url('{{ rtrim(config('app.frontend_url'), '/') }}/fonts/Zain-Arabic-Bold.woff2') format('woff2'); unicode-range: U+0600-06FF; }
@endif
/* 600px on computers, the full screen on phones */
@@media (max-width: 640px) { .card { width: 100% !important; } }
</style>
</head>
<body style="margin:0; padding:0; background-color:#F3E4C9; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F3E4C9;">
<tr>
<td align="center" style="padding: 32px 16px;">

<table role="presentation" class="card" width="600" cellpadding="0" cellspacing="0" style="width:600px; max-width:100%; background-color:#FDF4DD; border-radius:24px; overflow:hidden;">

{{-- HEADER --}}
<tr>
<td align="center" style="background-color:#6E142A; padding: 28px 24px;">
<img src="{{ rtrim(config('app.frontend_url'), '/') }}/assets/images/{{ rawurlencode('Full Layered Logo (LIGHT).png') }}" alt="{{ config('app.name') }}" width="160" style="display:block; width:160px; height:auto;">
</td>
</tr>

{{-- CONTENT --}}
<tr>
<td style="padding: 32px 28px;">
@yield('content')
</td>
</tr>

{{-- FOOTER --}}
<tr>
<td style="background-color:#6E142A; padding: 32px 28px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#FEF7E8; font-size:15px; font-weight:700; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:8px;">
@include('emails.title', ['title' => 'have-a-question'])
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:13px; padding-bottom:20px;">
<a href="mailto:hello@layered-eg.com" style="color:#FEF7E8; text-decoration:underline;">{{ __('Email Us') }}</a>
&nbsp;&middot;&nbsp;
<a href="https://www.instagram.com/layered_eg" style="color:#FEF7E8; text-decoration:underline;">{{ __('Slide into our DMs') }}</a>
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#FEF7E8; font-size:15px; font-weight:700; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:8px;">
@include('emails.title', ['title' => 'find-us'])
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:13px; padding-bottom:20px;">
<a href="https://www.instagram.com/layered_eg" style="color:#FEF7E8; text-decoration:underline;">{{ __('Instagram') }}</a>
&nbsp;&middot;&nbsp;
<a href="https://www.tiktok.com/@layered_eg" style="color:#FEF7E8; text-decoration:underline;">{{ __('TikTok') }}</a>
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#FEF7E8; font-size:15px; font-weight:700; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:8px;">
@include('emails.title', ['title' => 'kitchen-schedule'])
</td>
</tr>
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:rgba(254,247,232,0.8); font-size:13px; line-height:1.6; padding-bottom:20px;">
{{ __('Made fresh per order.') }}<br>
{{ __('Next-day delivery • Last order at 9:00 PM') }}
</td>
</tr>
<tr>
<td style="border-top:1px solid rgba(254,247,232,0.15); padding-top:16px; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:rgba(254,247,232,0.6); font-size:12px; text-align:center;">
{{ __('Copyright © :year Layered. All Rights Reserved.', ['year' => date('Y')]) }}<br>
{{ __('Designed and developed with love by Layered\'s team ;)') }}
</td>
</tr>
</table>
</td>
</tr>

</table>

</td>
</tr>
</table>
</body>
</html>
