@extends('emails.layout', ['subtitle' => 'Car Request Confirmation'])

@section('content')
    <h2 style="margin:0 0 12px;color:#050a30;font-size:20px;">Thank you, {{ $carRequest->name }}!</h2>
    <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
        We have received your car request (Reference: <strong>{{ $carRequest->reference }}</strong>) for a
        <strong>{{ $carRequest->make }} {{ $carRequest->model }}</strong>.
    </p>
    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
        Our sales team will review your preferences and get back to you shortly via phone or WhatsApp.
    </p>

    <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;font-size:13px;line-height:1.7;">
        <strong>Request Summary</strong><br>
        Vehicle: {{ $carRequest->make }} {{ $carRequest->model }}<br>
        Condition: {{ ucwords(str_replace('_', ' ', $carRequest->condition)) }}<br>
        @if($carRequest->year_from || $carRequest->year_to)
            Year Range: {{ $carRequest->year_from ?: 'Any' }} – {{ $carRequest->year_to ?: 'Any' }}<br>
        @endif
        @if($carRequest->budget_min || $carRequest->budget_max)
            Budget: {{ $carRequest->budget_min ? format_ngn($carRequest->budget_min) : 'Any' }} – {{ $carRequest->budget_max ? format_ngn($carRequest->budget_max) : 'Any' }}<br>
        @endif
        Timeline: {{ ucwords(str_replace('_', ' ', $carRequest->timeline)) }}
    </div>

    <p style="margin:22px 0 0;font-size:14px;">
        Want to speak with us right away?
        <a href="{{ whatsapp_url(setting('contact.whatsapp'), 'Hello KLG Autos, following up on my car request ' . $carRequest->reference . ' for ' . $carRequest->make . ' ' . $carRequest->model) }}" style="color:#0537a8;font-weight:bold;">
            Chat with us on WhatsApp
        </a>
        or call <strong>{{ setting('contact.phone', '+234 800 000 0000') }}</strong>.
    </p>
@endsection
