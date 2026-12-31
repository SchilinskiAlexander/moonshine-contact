<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineContact\Enums\SubmissionStatus;
use SchilinskiAlexander\MoonShineContact\Mail\ReplyMail;
use SchilinskiAlexander\MoonShineContact\Models\Reply;
use SchilinskiAlexander\MoonShineContact\Models\Submission;
use SchilinskiAlexander\MoonShineContact\Support\SubmissionReplier;

beforeEach(function (): void {
    config(['moonshine-contact.recipient' => 'info@demo-shop.test', 'app.name' => 'Demo-Shop']);
});

function replySubmission(array $attributes = []): Submission
{
    return Submission::query()->create([
        'name' => 'Radio Sonne',
        'email' => 'info@radio-sonne.test',
        'subject' => 'Sonderanfertigung',
        'message' => "Hallo,\nbitte in <b>Blau</b>.",
        'locale' => 'de',
        ...$attributes,
    ]);
}

it('sendet die Antwort, speichert sie und setzt den Status auf beantwortet', function (): void {
    Mail::fake();
    $submission = replySubmission();

    $reply = app(SubmissionReplier::class)->reply($submission, 'Re: Sonderanfertigung', "Hallo Radio Sonne,\ngern!", 'Admin');

    expect($reply->exists)->toBeTrue()
        ->and($submission->fresh()?->status)->toBe(SubmissionStatus::Answered)
        ->and($submission->replies()->count())->toBe(1)
        ->and($reply->sent_by)->toBe('Admin');

    Mail::assertSent(ReplyMail::class, static fn (ReplyMail $mail): bool => $mail->hasTo('info@radio-sonne.test', 'Radio Sonne')
        && $mail->hasReplyTo('info@demo-shop.test')
        && $mail->hasBcc('info@demo-shop.test')
        && $mail->envelope()->subject === 'Re: Sonderanfertigung');
});

it('verschickt ohne Kopie, wenn abgeschaltet', function (): void {
    Mail::fake();
    config(['moonshine-contact.reply.bcc_shop' => false]);

    app(SubmissionReplier::class)->reply(replySubmission(), 'Re: Test', 'Antwort');

    Mail::assertSent(ReplyMail::class, static fn (ReplyMail $mail): bool => ! $mail->hasBcc('info@demo-shop.test'));
});

it('speichert nichts, wenn der Versand fehlschlägt', function (): void {
    Mail::shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));
    $submission = replySubmission();

    expect(fn () => app(SubmissionReplier::class)->reply($submission, 'Re: Test', 'Antwort'))
        ->toThrow(RuntimeException::class, 'SMTP down');

    expect(Reply::query()->count())->toBe(0)
        ->and($submission->fresh()?->status)->toBe(SubmissionStatus::New);
});

it('rendert die Antwort escapt mit zitierter Originalnachricht', function (): void {
    $submission = replySubmission();
    $reply = $submission->replies()->create(['subject' => 'Re: Sonderanfertigung', 'message' => "# Hallo\n<script>x</script>"]);

    (new ReplyMail($reply))
        ->assertSeeInHtml('# Hallo')
        ->assertDontSeeInHtml('<script>x</script>', false)
        ->assertSeeInHtml('schrieb Radio Sonne')
        ->assertDontSeeInHtml('<b>Blau</b>', false)
        ->assertSeeInHtml('Blau');
});

it('schlägt Betreff und Antworttext vor', function (): void {
    $submission = replySubmission();

    expect($submission->replySubject())->toBe('Re: Sonderanfertigung')
        ->and(replySubmission(['subject' => 'RE: Frage'])->replySubject())->toBe('RE: Frage')
        ->and(replySubmission(['subject' => null])->replySubject())->toBe('Deine Anfrage')
        ->and(replySubmission(['subject' => null, 'locale' => 'en'])->replySubject())->toBe('Your request')
        ->and(SubmissionReplier::draft($submission))->toBe("Hallo Radio Sonne,\n\n\n\nViele Grüße\nDemo-Shop");

    config(['moonshine-contact.reply.signature' => 'Viele Grüße\nAlexander']);

    expect(SubmissionReplier::draft($submission))->toEndWith("Viele Grüße\nAlexander");
});

it('löscht Antworten mit der Anfrage', function (): void {
    $submission = replySubmission();
    $submission->replies()->create(['subject' => 'Re: X', 'message' => 'Y']);

    $submission->delete();

    expect(Reply::query()->count())->toBe(0);
});
