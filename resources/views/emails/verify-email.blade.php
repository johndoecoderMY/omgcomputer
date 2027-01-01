@extends('emails.layout')

@php
    $emailTitle = 'Verify your OMG Computer account';
    $emailKicker = 'EMAIL VERIFICATION';
@endphp

@section('email-content')
<tr>
    <td class="email-content-padding" style="padding:36px;">
        <p style="margin:0 0 8px;font-size:14px;color:#64748b;">Hello {{ $recipientName }},</p>
        <h1 class="email-heading" style="margin:0 0 14px;font-size:28px;line-height:36px;color:#12263f;">Verify your email address</h1>
        <p style="margin:0 0 24px;font-size:16px;line-height:26px;color:#475569;">Confirm this email address to activate your OMG Computer account.</p>
        <a href="{{ $verificationUrl }}" style="display:inline-block;padding:14px 22px;background:#2d7ff9;color:#fff;text-align:center;text-decoration:none;border-radius:8px;font-size:15px;font-weight:bold;">Verify email address</a>
        <p style="margin:24px 0 8px;font-size:13px;line-height:20px;color:#64748b;">If the button doesn’t work, copy and paste this link into your browser:</p>
        <p style="margin:0;font-size:13px;line-height:20px;word-break:break-all;"><a href="{{ $verificationUrl }}" style="color:#2563eb;">{{ $verificationUrl }}</a></p>
        <p style="margin:24px 0 0;font-size:13px;line-height:20px;color:#64748b;">This link is time-limited. If you didn’t create an account, you can ignore this email.</p>
    </td>
</tr>
@endsection

@section('email-footer')
@include('emails.partials.footer')
@endsection
