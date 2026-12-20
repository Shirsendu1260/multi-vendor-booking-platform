@extends('emails.layout')

@section('title', 'New Vendor Application - ' . config('app.name'))

@section('content')
    <p style="margin:0 0 16px; font-size:16px; color:#333333;">
        Hi {{ $adminName }},
    </p>

    <p style="margin:0 0 24px; font-size:15px; color:#555555; line-height:1.5;">
        A customer has submitted a vendor application and is waiting for review.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px; background-color:#f4f4f7; border-radius:6px;">
        <tr>
            <td style="padding:16px 18px; font-size:14px; color:#333333; line-height:1.7;">
                <strong>Business name:</strong> {{ $businessName }}<br>
                <strong>Applicant:</strong> {{ $applicantName }}<br>
                <strong>Email:</strong> {{ $applicantEmail }}<br>
                <strong>Application ID:</strong> #{{ $vendorProfileId }}
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:13px; color:#9a9a9a;">
        Sign in to the admin panel to review the application and government ID document.
    </p>
@endsection
