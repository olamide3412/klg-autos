<?php

namespace App\Mail;

use App\Models\CarRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CarRequestNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CarRequest $carRequest)
    {
        $this->carRequest->loadMissing('car');
    }

    public function envelope(): Envelope
    {
        $company = setting('general.company_name', 'KLG Autos');
        $subject = "[{$company}] New Car Request: {$this->carRequest->make} {$this->carRequest->model} ({$this->carRequest->reference})";

        return new Envelope(
            subject: $subject,
            replyTo: $this->carRequest->email ? [$this->carRequest->email] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.car-request-notification',
        );
    }
}
