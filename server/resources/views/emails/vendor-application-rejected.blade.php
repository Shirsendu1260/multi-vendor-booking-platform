@extends('emails.layout')

@section('title', 'Vendor Application Rejected - ' . config('app.name'))

@section('content')
    <p style="margin:0 0 16px; font-size:16px; color:#333333;">
        Hi {{ $vendorName }},
    </p>

    <p style="margin:0 0 24px; font-size:15px; color:#555555; line-height:1.5;">
        Your vendor application for <strong>{{ $businessName }}</strong> has been rejected.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px; background-color:#f4f4f7; border-radius:6px;">
        <tr>
            <td style="padding:16px 18px; font-size:14px; color:#333333; line-height:1.7;">
                <strong>Reason:</strong><br>
                <span style="white-space:pre-line;">{{ $reviewReason }}</span>
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:13px; color:#9a9a9a;">
        You can address the reason above and submit a new application from your account.
    </p>
@endsection
