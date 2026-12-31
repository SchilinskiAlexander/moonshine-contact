<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineContact\Enums\SubmissionStatus;
use SchilinskiAlexander\MoonShineContact\Mail\ReplyMail;
use SchilinskiAlexander\MoonShineContact\Models\Reply;
use SchilinskiAlexander\MoonShineContact\Models\Submission;

/**
 * Beantwortet eine Anfrage per Mail und merkt sich die Antwort.
 */
final class SubmissionReplier
{
    /**
     * Mail wird sofort (nicht über die Queue) verschickt: Schlägt der Versand fehl,
     * wird nichts gespeichert und der Status bleibt unverändert.
     */
    public function reply(Submission $submission, string $subject, string $message, ?string $sentBy = null): Reply
    {
        return DB::transaction(static function () use ($submission, $subject, $message, $sentBy): Reply {
            /** @var Reply $reply */
            $reply = $submission->replies()->create([
                'subject' => trim($subject),
                'message' => trim($message),
                'sent_by' => $sentBy,
            ]);

            $reply->setRelation('submission', $submission);
            Mail::send(new ReplyMail($reply));

            $submission->forceFill(['status' => SubmissionStatus::Answered])->save();

            return $reply;
        });
    }

    /**
     * Vorschlag für den Antworttext: Anrede, Platz für die Antwort, Grußformel.
     */
    public static function draft(Submission $submission): string
    {
        $locale = $submission->locale ?: null;
        $signature = config('moonshine-contact.reply.signature');

        if (! is_string($signature) || trim($signature) === '') {
            $signature = (string) __('moonshine-contact::contact.reply.signature', ['app' => config('app.name')], $locale);
        }

        return __('moonshine-contact::contact.reply.greeting', ['name' => $submission->name], $locale)
            ."\n\n\n\n".str_replace('\n', "\n", $signature);
    }
}
