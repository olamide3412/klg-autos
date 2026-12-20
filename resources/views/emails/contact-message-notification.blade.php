@extends('emails.layout', ['subtitle' => 'New Contact Message'])

@section('content')
    <h2 style="margin:0 0 12px;color:#050a30;font-size:20px;">New Contact Message</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse;font-size:14px;border:1px solid #e2e8f0;">
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;width:30%;border-bottom:1px solid #e2e8f0;">Name</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $contactMessage->name }}</td>
        </tr>
        @if($contactMessage->email)
        <tr>
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Email</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $contactMessage->email }}</td>
        </tr>
        @endif
        @if($contactMessage->phone)
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Phone</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $contactMessage->phone }}</td>
        </tr>
        @endif
        @if($contactMessage->subject)
        <tr>
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Subject</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $contactMessage->subject }}</td>
        </tr>
        @endif
        <tr>
            <td style="font-weight:bold;color:#050a30;vertical-align:top;">Message</td>
            <td style="white-space:pre-line;">{{ $contactMessage->message }}</td>
        </tr>
    </table>
@endsection
