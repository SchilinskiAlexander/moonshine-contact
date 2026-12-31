<x-mail::message>
# {{ __('moonshine-contact::contact.mail.heading') }}

**{{ __('moonshine-contact::contact.fields.name') }}:** {{ $submission->name }}<br>
**{{ __('moonshine-contact::contact.fields.email') }}:** {{ $submission->email }}<br>
@if ($submission->subject)
**{{ __('moonshine-contact::contact.fields.subject') }}:** {{ $submission->subject }}<br>
@endif
@if ($submission->order_number)
**{{ __('moonshine-contact::contact.fields.order_number') }}:** {{ $submission->order_number }}<br>
@endif

<x-mail::panel>
{!! nl2br(e($submission->message)) !!}
</x-mail::panel>

{{ __('moonshine-contact::contact.mail.reply_hint') }}

<small>{{ __('moonshine-contact::contact.mail.received_at', ['date' => $submission->created_at->format('d.m.Y H:i')]) }}</small>
</x-mail::message>
