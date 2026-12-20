<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        $company = setting('general.company_name', 'KLG Autos');
        $subj = $this->contactMessage->subject ?: 'New Contact Message';

        return new Envelope(
            subject: "[{$company}] {$subj} — from {$this->contactMessage->name}",
            replyTo: $this->contactMessage->email ? [$this->contactMessage->email] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-message-notification',
        );
    }
}
