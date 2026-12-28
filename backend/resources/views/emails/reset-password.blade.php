@extends('emails.layout')

@section('subject', 'Reset your Layered password')

@section('content')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:16px; padding-bottom:8px;">
Hi {{ $user->first_name }},
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#F48486; font-size:26px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; padding-bottom:16px;">
@include('emails.title', ['title' => 'reset-password'])
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:14px; line-height:1.6; padding-bottom:28px;">
We got a request to reset the password on your Layered account.<br>If that was you, tap the button below to choose a new one.
</td>
</tr>

{{-- BUTTON --}}
<tr>
<td align="center" style="padding-bottom:24px;">
<a href="{{ $resetUrl }}" style="display:inline-block; width:80%; background-color:#FEFBF3; border:1px solid #6E142A; border-radius:999px; padding:16px 0; font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:14px; font-weight:800; text-transform:uppercase; letter-spacing:0.02em; color:#F48486; text-decoration:none; text-align:center;">
Reset Password
</a>
</td>
</tr>

<tr>
<td style="background-color:#FCECC5; border-radius:20px; padding:20px 24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#6E142A; font-size:13px; line-height:1.6;">
This link expires in {{ $expiryMinutes }} minutes.<br>
If you didn't request this, no action is needed &mdash; your password is unchanged.
</td>
</tr>
</table>
</td>
</tr>

<tr>
<td align="center" style="font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:rgba(110,20,42,0.6); font-size:12px; line-height:1.6; padding-top:20px;">
Having trouble with the button? Copy and paste this link into your browser:<br>
<span style="word-break:break-all;">{{ $resetUrl }}</span>
</td>
</tr>

</table>
@endsection
