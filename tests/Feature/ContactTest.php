<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineContact\Contracts\ContactEmailCheck;
use SchilinskiAlexander\MoonShineContact\Enums\SubmissionStatus;
use SchilinskiAlexander\MoonShineContact\Mail\ContactMail;
use SchilinskiAlexander\MoonShineContact\Models\Submission;
use SchilinskiAlexander\MoonShineContact\Support\SpamGuard;

beforeEach(function (): void {
    Mail::fake();
    config(['moonshine-contact.recipient' => 'info@demo-shop.test']);
});

/**
 * Gültige Anfrage; das Formular wurde vor 10 Sekunden geladen.
 *
 * @return array<string, mixed>
 */
function contactRequest(array $overrides = []): array
{
    test()->travel(-10)->seconds();
    $timestamp = SpamGuard::timestamp();
    test()->travelBack();

    return [
        'name' => 'Radio Sonne',
        'email' => 'Info@Radio-Sonne.test',
        'subject' => 'Sonderanfertigung',
        'order_number' => 'A-1234',
        'message' => "Hallo,\nich hätte gern ein Design in Blau.",
        'privacy' => '1',
        SpamGuard::TIMESTAMP_FIELD => $timestamp,
        SpamGuard::JS_FIELD => SpamGuard::jsToken($timestamp),
        'website' => '',
        ...$overrides,
    ];
}

it('zeigt das Formular mit Honeypot, Zeitstempel und Datenschutz-Häkchen', function (): void {
    $this->get('/kontakt')
        ->assertOk()
        ->assertSee('Kontakt')
        ->assertSee('name="website"', false)
        ->assertSee('name="'.SpamGuard::TIMESTAMP_FIELD.'"', false)
        ->assertSee('name="'.SpamGuard::JS_FIELD.'"', false)
        ->assertSee('name="privacy"', false)
        ->assertSee('Bestellnummer');
});

it('speichert die Anfrage und mailt sie mit Antwort an den Absender', function (): void {
    $this->post('/kontakt', contactRequest())
        ->assertRedirect(route('contact.show'))
        ->assertSessionHas('contact_sent');

    $submission = Submission::query()->sole();

    expect($submission->status)->toBe(SubmissionStatus::New)
        ->and($submission->email)->toBe('info@radio-sonne.test')
        ->and($submission->order_number)->toBe('A-1234')
        ->and($submission->ip_anonymized)->toBe('127.0.0.0')
        ->and($submission->privacy_accepted_at)->not->toBeNull()
        ->and($submission->mailed_at)->not->toBeNull();

    Mail::assertQueued(ContactMail::class, static fn (ContactMail $mail): bool => $mail->hasTo('info@demo-shop.test')
        && $mail->hasReplyTo('info@radio-sonne.test', 'Radio Sonne')
        && $mail->envelope()->subject === 'Kontaktanfrage: Sonderanfertigung (Radio Sonne)');
});

it('rendert die Mail mit escapter Nachricht', function (): void {
    $submission = Submission::query()->create([
        'name' => 'Test', 'email' => 'a@b.test', 'message' => "<script>alert(1)</script>\nZeile 2", 'subject' => null,
    ]);

    (new ContactMail($submission))
        ->assertSeeInHtml('Neue Kontaktanfrage')
        ->assertDontSeeInHtml('<script>alert(1)</script>', false)
        ->assertSeeInHtml('Zeile 2');
});

it('verlangt Pflichtfelder und Datenschutz-Einwilligung', function (): void {
    $this->post('/kontakt', contactRequest(['name' => '', 'email' => 'kein-mail', 'message' => 'kurz', 'privacy' => null]))
        ->assertSessionHasErrors(['name', 'email', 'message', 'privacy']);

    expect(Submission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('erkennt Spam, speichert ihn ohne Mail und antwortet wie bei Erfolg', function (array $overrides, string $reason): void {
    $this->post('/kontakt', contactRequest($overrides))
        ->assertRedirect(route('contact.show'))
        ->assertSessionHas('contact_sent');

    $submission = Submission::query()->sole();

    expect($submission->status)->toBe(SubmissionStatus::Spam)
        ->and($submission->spam_reason)->toBe($reason)
        ->and($submission->mailed_at)->toBeNull();

    Mail::assertNothingQueued();
})->with([
    'Honeypot ausgefüllt' => [['website' => 'https://spam.test'], 'honeypot'],
    'kein Zeitstempel' => [[SpamGuard::TIMESTAMP_FIELD => ''], 'timestamp'],
    'gefälschter Zeitstempel' => [[SpamGuard::TIMESTAMP_FIELD => (string) (time() - 60)], 'timestamp'],
    'zu viele Links' => [['message' => 'Kauf hier https://a.test https://b.test www.c.test https://d.test'], 'links'],
    'ohne JavaScript' => [[SpamGuard::JS_FIELD => ''], 'no_js'],
    'Link-Markup' => [['message' => 'Gute Seite [url=https://spam.test]hier[/url] schau mal'], 'links'],
]);

it('erkennt zu schnelles Absenden und abgelaufene Formulare', function (): void {
    $this->post('/kontakt', contactRequest([SpamGuard::TIMESTAMP_FIELD => SpamGuard::timestamp()]));

    $this->travel(-2)->days();
    $old = SpamGuard::timestamp();
    $this->travelBack();
    $this->post('/kontakt', contactRequest([SpamGuard::TIMESTAMP_FIELD => $old]));

    expect(Submission::query()->orderBy('id')->pluck('spam_reason')->all())->toBe(['too_fast', 'expired']);
});

it('begrenzt die Anfragen je Minute', function (): void {
    config(['moonshine-contact.spam.per_minute' => 5]);

    foreach (range(1, 5) as $ignored) {
        $this->post('/kontakt', contactRequest())->assertRedirect();
    }

    $this->post('/kontakt', contactRequest())->assertStatus(429);
});

it('löscht alte Anfragen beim Prunen', function (): void {
    Submission::query()->create(['name' => 'Alt', 'email' => 'a@b.test', 'message' => 'Alte Nachricht', 'created_at' => now()->subDays(400)]);
    Submission::query()->create(['name' => 'Neu', 'email' => 'a@b.test', 'message' => 'Neue Nachricht']);

    $this->artisan('model:prune', ['--model' => [Submission::class]])->assertSuccessful();

    expect(Submission::query()->pluck('name')->all())->toBe(['Neu']);
});

it('legt Anfragen von abgelehnten Absender-Adressen als Spam ab', function (): void {
    app()->bind(ContactEmailCheck::class, static fn (): ContactEmailCheck => new class implements ContactEmailCheck
    {
        public function reason(string $email): ?string
        {
            return str_ends_with($email, '@wegwerf.test') ? 'Wegwerf-Postfach' : null;
        }
    });

    $this->post('/kontakt', contactRequest(['email' => 'bot@wegwerf.test']))->assertSessionHas('contact_sent');

    expect(Submission::query()->sole()->spam_reason)->toBe('email');
    Mail::assertNothingQueued();
});

it('legt ab der Tagesgrenze je IP alles als Spam ab', function (): void {
    config(['moonshine-contact.spam.per_ip_per_day' => 2, 'moonshine-contact.spam.per_minute' => 100]);

    foreach (range(1, 3) as $ignored) {
        $this->post('/kontakt', contactRequest())->assertSessionHas('contact_sent');
    }

    expect(Submission::query()->orderBy('id')->pluck('spam_reason')->all())->toBe([null, null, 'rate_limit']);
    Mail::assertQueuedCount(2);
});
