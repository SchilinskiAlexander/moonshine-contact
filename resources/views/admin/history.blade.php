{{-- Verlauf aller Anfragen einer Absender-Adresse (ohne Spam) samt Antworten, neueste zuerst. --}}
<div class="box" style="margin-top:1.5rem">
    @if ($isCustomer)
        <h3 style="font-weight:600;font-size:1.05rem;margin-bottom:1rem">{{ __('moonshine-contact::contact.admin.requests', ['count' => $submissions->count()]) }}</h3>
    @else
        <p style="margin-bottom:1rem">
            <strong style="font-size:1.1rem">{{ $name }}</strong> · <a href="mailto:{{ $email }}">{{ $email }}</a><br>
            <small style="opacity:.7">{{ __('moonshine-contact::contact.admin.no_customer') }}</small>
        </p>
    @endif

    @foreach ($submissions as $submission)
        <div style="padding:1rem 0;border-top:1px solid rgba(127,127,127,.2)">
            <p>
                <strong>{{ $submission->created_at->format('d.m.Y H:i') }}</strong>
                · {{ $submission->subject ?: __('moonshine-contact::contact.mail.no_subject') }}
                <span class="badge badge-{{ $submission->status->getColor() }}" style="margin-left:.25rem">{{ $submission->status->toString() }}</span>
                @if ($submission->order_number)
                    · {{ __('moonshine-contact::contact.fields.order_number') }}: {{ $submission->order_number }}
                @endif
            </p>
            <div style="white-space:pre-line;margin-top:.5rem">{{ $submission->message }}</div>

            @foreach ($submission->replies as $reply)
                <div style="margin:.75rem 0 0 1rem;padding-left:.75rem;border-left:3px solid rgb(var(--primary, 120 67 233))">
                    <small>
                        <strong>{{ __('moonshine-contact::contact.admin.reply_by', ['date' => $reply->created_at->format('d.m.Y H:i')]) }}</strong>
                        @if ($reply->sent_by)
                            ({{ $reply->sent_by }})
                        @endif
                    </small>
                    <div style="white-space:pre-line;margin-top:.25rem">{{ $reply->message }}</div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
