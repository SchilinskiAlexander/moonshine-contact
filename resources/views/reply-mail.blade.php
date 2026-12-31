{{-- Text als HTML-Block, damit Zeichen wie „#“ oder „1.“ im Text nicht als Markdown gelten. --}}
<x-mail::message>
<div>{!! nl2br(e(trim($reply->message))) !!}</div>

<x-mail::subcopy>
<div>{{ __('moonshine-contact::contact.reply.quote', ['date' => $submission->created_at->format('d.m.Y H:i'), 'name' => $submission->name]) }}<br>
{!! nl2br(e(trim($submission->message))) !!}</div>
</x-mail::subcopy>
</x-mail::message>
