@extends('emails.layout')

@section('title', 'Your Password Reset OTP - ' . config('app.name'))

@section('content')
    <p style="margin:0 0 16px; font-size:16px; color:#333333;">
        Hi {{ $userName }},
    </p>

    <p style="margin:0 0 24px; font-size:15px; color:#555555; line-height:1.5;">
        Use the code below to reset your password. This code expires in {{ $expiryMinutes }} minutes.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
        <tr>
            <td align="center" style="background-color:#f4f4f7; border-radius:6px; padding:18px;">
                <span style="font-size:32px; font-weight:bold; letter-spacing:6px; color:#1a1a2e;">
                    {{ $otp }}
                </span>
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:13px; color:#9a9a9a;">
        Didn't request a password reset? You can ignore this email, your password won't change.
    </p>
@endsection