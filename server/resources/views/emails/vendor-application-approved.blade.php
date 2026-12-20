@extends('emails.layout')

@section('title', 'Vendor Application Approved - ' . config('app.name'))

@section('content')
    <p style="margin:0 0 16px; font-size:16px; color:#333333;">
        Hi {{ $vendorName }},
    </p>

    <p style="margin:0 0 24px; font-size:15px; color:#555555; line-height:1.5;">
        Your vendor application for <strong>{{ $businessName }}</strong> has been approved.
        Your account now has vendor access.
    </p>

    <p style="margin:0; font-size:13px; color:#9a9a9a;">
        You can now add your services and availability from your vendor account.
    </p>
@endsection
