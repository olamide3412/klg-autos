@extends('emails.layout', ['subtitle' => 'New Car Request Submission'])

@section('content')
    <h2 style="margin:0 0 12px;color:#050a30;font-size:20px;">New Car Request: {{ $carRequest->reference }}</h2>
    <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
        A customer submitted a new car request on the website.
    </p>

    @if($carRequest->car)
        <div style="background-color:#eef4ff;border-left:4px solid #0537a8;padding:12px 16px;margin-bottom:18px;border-radius:4px;">
            <strong style="color:#050a30;font-size:13px;">Linked Inventory Vehicle:</strong><br>
            <a href="{{ url('/cars/' . $carRequest->car->slug) }}" style="color:#0537a8;font-size:14px;font-weight:bold;">
                {{ $carRequest->car->title }} ({{ format_ngn($carRequest->car->price) }})
            </a>
        </div>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse;font-size:14px;border:1px solid #e2e8f0;">
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;width:40%;border-bottom:1px solid #e2e8f0;">Customer Name</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->name }}</td>
        </tr>
        <tr>
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Phone / WhatsApp</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->phone }}</td>
        </tr>
        @if($carRequest->email)
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Email</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->email }}</td>
        </tr>
        @endif
        <tr>
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Make &amp; Model</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->make }} {{ $carRequest->model }}</td>
        </tr>
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Condition</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ ucwords(str_replace('_', ' ', $carRequest->condition)) }}</td>
        </tr>
        @if($carRequest->year_from || $carRequest->year_to)
        <tr>
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Year Range</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->year_from ?: 'Any' }} – {{ $carRequest->year_to ?: 'Any' }}</td>
        </tr>
        @endif
        @if($carRequest->budget_min || $carRequest->budget_max)
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Budget Range</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->budget_min ? format_ngn($carRequest->budget_min) : 'Any' }} – {{ $carRequest->budget_max ? format_ngn($carRequest->budget_max) : 'Any' }}</td>
        </tr>
        @endif
        @if($carRequest->color)
        <tr>
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Preferred Color</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->color }}</td>
        </tr>
        @endif
        @if($carRequest->transmission)
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Transmission</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->transmission }}</td>
        </tr>
        @endif
        @if($carRequest->fuel_type)
        <tr>
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Fuel Type</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $carRequest->fuel_type }}</td>
        </tr>
        @endif
        <tr style="background-color:#f8fafc;">
            <td style="font-weight:bold;color:#050a30;border-bottom:1px solid #e2e8f0;">Timeline</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ ucwords(str_replace('_', ' ', $carRequest->timeline)) }}</td>
        </tr>
        @if($carRequest->notes)
        <tr>
            <td style="font-weight:bold;color:#050a30;vertical-align:top;">Notes</td>
            <td style="white-space:pre-line;">{{ $carRequest->notes }}</td>
        </tr>
        @endif
    </table>

    <p style="margin:22px 0 0;">
        <a href="{{ url('/admin/requests') }}" style="display:inline-block;background-color:#f6c71f;color:#050a30;text-decoration:none;font-weight:bold;padding:12px 20px;border-radius:8px;font-size:14px;">
            View in Admin Inbox
        </a>
    </p>
@endsection
