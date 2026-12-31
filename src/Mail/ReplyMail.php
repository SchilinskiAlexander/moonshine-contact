<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use SchilinskiAlexander\MoonShineContact\Http\Controllers\ContactController;
use SchilinskiAlexander\MoonShineContact\Models\Reply;

/**
 * Antwort aus dem Admin an den Absender einer Anfrage, mit zitierter Originalnachricht.
 * Antworten des Kunden gehen an die Kontakt-Adresse des Shops.
 */
final class ReplyMail extends Mailable
{
    public function __construct(public Reply $reply)
    {
        $locale = $reply->submission->locale;

        if (is_string($locale) && $locale !== '') {
            $this->locale($locale);
        }
    }

    public function envelope(): Envelope
    {
        $shop = ContactController::recipient();
        $copy = $shop !== null && (bool) config('moonshine-contact.reply.bcc_shop', true);

        return new Envelope(
            to: [new Address($this->reply->submission->email, $this->reply->submission->name)],
            bcc: $copy ? [$shop] : [],
            replyTo: $shop !== null ? [$shop] : [],
            subject: $this->reply->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'moonshine-contact::reply-mail',
            with: [
                'reply' => $this->reply,
                'submission' => $this->reply->submission,
            ],
        );
    }
}
