<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use SchilinskiAlexander\MoonShineContact\Models\Submission;

/**
 * Benachrichtigung über eine neue Anfrage; „Antworten“ geht direkt an den Absender.
 */
final class ContactMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Submission $submission) {}

    public function envelope(): Envelope
    {
        $subject = trim((string) $this->submission->subject);

        return new Envelope(
            replyTo: [new Address($this->submission->email, $this->submission->name)],
            subject: (string) __('moonshine-contact::contact.mail.subject', [
                'subject' => $subject !== '' ? $subject : __('moonshine-contact::contact.mail.no_subject'),
                'name' => $this->submission->name,
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'moonshine-contact::mail',
            with: ['submission' => $this->submission],
        );
    }
}
