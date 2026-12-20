<?php

namespace App\Mail;

use App\Models\CarRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CarRequestConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CarRequest $carRequest) {}

    public function envelope(): Envelope
    {
        $company = setting('general.company_name', 'KLG Autos');

        return new Envelope(
            subject: "We Received Your Car Request ({$this->carRequest->reference}) — {$company}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.car-request-confirmation',
        );
    }
}
