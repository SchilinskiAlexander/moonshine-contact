<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineContact\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineContact\Enums\SubmissionStatus;
use SchilinskiAlexander\MoonShineContact\Mail\ContactMail;
use SchilinskiAlexander\MoonShineContact\Models\Submission;
use SchilinskiAlexander\MoonShineContact\Support\SpamGuard;

final class ContactController
{
    public function show(): View
    {
        return view('moonshine-contact::page', [
            'layout' => self::layout(),
        ]);
    }

    public function store(Request $request, SpamGuard $guard): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'order_number' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'min:10', 'max:10000'],
            'privacy' => ['accepted'],
        ], [], [
            'name' => __('moonshine-contact::contact.fields.name'),
            'email' => __('moonshine-contact::contact.fields.email'),
            'subject' => __('moonshine-contact::contact.fields.subject'),
            'order_number' => __('moonshine-contact::contact.fields.order_number'),
            'message' => __('moonshine-contact::contact.fields.message'),
            'privacy' => __('moonshine-contact::contact.fields.privacy_short'),
        ]);

        $spamReason = $guard->check($request, $data['message']);

        $submission = Submission::query()->create([
            'status' => $spamReason !== null ? SubmissionStatus::Spam : SubmissionStatus::New,
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'subject' => filled($data['subject'] ?? null) ? trim((string) $data['subject']) : null,
            'order_number' => filled($data['order_number'] ?? null) ? trim((string) $data['order_number']) : null,
            'message' => trim($data['message']),
            'spam_reason' => $spamReason,
            'ip_anonymized' => Submission::anonymizeIp($request->ip()),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'locale' => app()->getLocale(),
            'privacy_accepted_at' => now(),
        ]);

        // Spam bekommt dieselbe Rückmeldung, damit Bots nichts lernen.
        if (! $submission->isSpam() && ($recipient = self::recipient()) !== null) {
            Mail::to($recipient)->queue(new ContactMail($submission));
            $submission->forceFill(['mailed_at' => now()])->save();
        }

        return redirect()
            ->route('contact.show')
            ->with('contact_sent', __('moonshine-contact::contact.sent'));
    }

    public static function recipient(): ?string
    {
        foreach ([config('moonshine-contact.recipient'), config('moonshine-shop.mail.admin_address'), config('mail.from.address')] as $address) {
            if (is_string($address) && filter_var($address, FILTER_VALIDATE_EMAIL) !== false) {
                return $address;
            }
        }

        return null;
    }

    public static function layout(): string
    {
        $layout = config('moonshine-contact.layout') ?? config('moonshine-shop.layout');

        return is_string($layout) && $layout !== '' ? $layout : 'moonshine-contact::layout';
    }
}
