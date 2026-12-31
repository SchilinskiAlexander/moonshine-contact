<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use SchilinskiAlexander\MoonShineContact\Enums\SubmissionStatus;

/**
 * Anfrage über das Kontaktformular.
 *
 * @property int $id
 * @property SubmissionStatus $status
 * @property string $name
 * @property string $email
 * @property string|null $subject
 * @property string|null $order_number
 * @property string $message
 * @property string|null $spam_reason
 * @property string|null $ip_anonymized
 * @property string|null $user_agent
 * @property string|null $locale
 * @property Carbon|null $privacy_accepted_at
 * @property Carbon|null $mailed_at
 * @property Carbon $created_at
 * @property-read Collection<int, Reply> $replies
 */
class Submission extends Model
{
    use MassPrunable;

    protected $table = 'contact_submissions';

    protected $guarded = ['id'];

    /**
     * Antworten mitlöschen, auch ohne Fremdschlüssel-Prüfung der Datenbank (Massen-Prunen löscht per Cascade).
     */
    protected static function booted(): void
    {
        static::deleting(static function (Submission $submission): void {
            $submission->replies()->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'privacy_accepted_at' => 'datetime',
            'mailed_at' => 'datetime',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays((int) config('moonshine-contact.retention_days', 365)));
    }

    /**
     * @return HasMany<Reply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class)->oldest();
    }

    /**
     * Betreff für eine Antwort: „Re: …“ (ohne doppeltes „Re:“).
     */
    public function replySubject(): string
    {
        $subject = trim((string) $this->subject);

        if ($subject === '') {
            return (string) __('moonshine-contact::contact.reply.default_subject', [], $this->locale);
        }

        return preg_match('/^re:/i', $subject) === 1 ? $subject : 'Re: '.$subject;
    }

    public function isSpam(): bool
    {
        return $this->status === SubmissionStatus::Spam;
    }

    /**
     * IPv4: letztes Oktett, IPv6: alles nach /48 auf 0 setzen.
     */
    public static function anonymizeIp(?string $ip): ?string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $packed = (string) inet_pton($ip);
        $mask = strlen($packed) === 4
            ? "\xff\xff\xff\x00"
            : str_repeat("\xff", 6).str_repeat("\x00", 10);

        return (string) inet_ntop($packed & $mask);
    }
}
