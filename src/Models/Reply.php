<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Antwort aus dem Admin auf eine Anfrage (wird beim Löschen der Anfrage mitgelöscht).
 *
 * @property int $id
 * @property int $submission_id
 * @property string $subject
 * @property string $message
 * @property string|null $sent_by
 * @property Carbon $created_at
 */
class Reply extends Model
{
    protected $table = 'contact_replies';

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Submission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
