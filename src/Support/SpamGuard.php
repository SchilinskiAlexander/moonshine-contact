<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use SchilinskiAlexander\MoonShineContact\Contracts\ContactEmailCheck;

/**
 * Spamschutz ohne externe Dienste:
 * – Honeypot: unsichtbares Feld, das nur Bots ausfüllen;
 * – Ausfüllzeit: verschlüsselter Zeitstempel, zu schnell oder zu alt gilt als Spam;
 * – JavaScript-Nachweis: ein Feld, das erst das Skript im Browser bei Bedienung setzt;
 * – Links: zu viele Links oder Link-Markup (BBCode, HTML) in der Nachricht;
 * – Absender-Adresse über ContactEmailCheck (z. B. Wegwerf-Postfächer);
 * – Anfragen je IP-Adresse und Tag.
 */
final class SpamGuard
{
    public const string TIMESTAMP_FIELD = '_started';

    public const string JS_FIELD = '_human';

    public function __construct(private readonly ContactEmailCheck $emails) {}

    public static function honeypotField(): string
    {
        return (string) config('moonshine-contact.spam.honeypot', 'website');
    }

    /**
     * Verschlüsselter Zeitstempel für das Formular (nicht manipulierbar).
     */
    public static function timestamp(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    /**
     * Wert, den das Skript im Browser in das JavaScript-Feld schreibt.
     */
    public static function jsToken(string $timestamp): string
    {
        return substr(hash('sha256', $timestamp), 0, 16);
    }

    /**
     * Grund, warum die Anfrage als Spam gilt, sonst null. Zählt die Anfrage für die Tagesgrenze.
     */
    public function check(Request $request, string $message): ?string
    {
        if (filled($request->input(self::honeypotField()))) {
            return 'honeypot';
        }

        $timestamp = (string) $request->input(self::TIMESTAMP_FIELD);
        $started = $this->startedAt($timestamp);

        if ($started === null) {
            return 'timestamp';
        }

        $elapsed = now()->getTimestamp() - $started;

        if ($elapsed < (int) config('moonshine-contact.spam.min_seconds', 3)) {
            return 'too_fast';
        }

        if ($elapsed > (int) config('moonshine-contact.spam.max_age_hours', 24) * 3600) {
            return 'expired';
        }

        if ((bool) config('moonshine-contact.spam.require_js', true)
            && ! hash_equals(self::jsToken($timestamp), (string) $request->input(self::JS_FIELD))) {
            return 'no_js';
        }

        $links = preg_match_all('#(https?://|www\.)#i', $message);

        if ($links > (int) config('moonshine-contact.spam.max_links', 3) || preg_match('#\[url[=\]]|<a\s+href#i', $message) === 1) {
            return 'links';
        }

        if ($this->emails->reason((string) $request->input('email')) !== null) {
            return 'email';
        }

        $key = 'contact-form:'.$request->ip();
        $limit = (int) config('moonshine-contact.spam.per_ip_per_day', 10);

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return 'rate_limit';
        }

        RateLimiter::hit($key, 86400);

        return null;
    }

    private function startedAt(string $value): ?int
    {
        if ($value === '') {
            return null;
        }

        try {
            $timestamp = Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($timestamp) ? (int) $timestamp : null;
    }
}
