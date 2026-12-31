{{-- Kontaktformular; auch in eigene Seiten einbindbar: @include('moonshine-contact::form') --}}
@use('SchilinskiAlexander\MoonShineContact\Support\SpamGuard')
@use('SchilinskiAlexander\MoonShineContact\Http\Controllers\ContactController')
@php
    $t = static fn (string $key): string => (string) __("moonshine-contact::contact.{$key}");
    $privacyUrl = Route::has('legal.privacy') ? route('legal.privacy') : null;
    $input = 'mt-1 block w-full rounded border border-gray-300 px-3 py-2';
    $honeypot = SpamGuard::honeypotField();
@endphp

@if (session('contact_sent'))
    <p class="mb-4 rounded border border-green-300 bg-green-50 p-3 text-green-900" role="status">{{ session('contact_sent') }}</p>
@endif

<form method="post" action="{{ route('contact.store') }}" class="space-y-4" novalidate>
    @csrf
    @php($contactTimestamp = SpamGuard::timestamp())
    <input type="hidden" name="{{ SpamGuard::TIMESTAMP_FIELD }}" value="{{ $contactTimestamp }}">
    <input type="hidden" name="{{ SpamGuard::JS_FIELD }}" value="" data-human="{{ SpamGuard::jsToken($contactTimestamp) }}">
    <script>
        // Erst bei echter Bedienung setzen: Bots ohne Browser schicken das Feld leer.
        (() => {
            const field = document.currentScript.previousElementSibling;
            const set = () => { field.value = field.dataset.human; };
            ['pointerdown', 'keydown', 'focusin', 'touchstart'].forEach((type) => field.form?.addEventListener(type, set, { once: true }));
            field.form?.addEventListener('submit', set);
        })();
    </script>
    <noscript><p class="text-sm">{{ __('moonshine-contact::contact.no_js', ['email' => ContactController::recipient() ?? '']) }}</p></noscript>

    {{-- Honeypot: für Menschen unsichtbar, Bots füllen es aus. --}}
    <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
        <label for="contact-{{ $honeypot }}">{{ $t('fields.honeypot') }}</label>
        <input type="text" id="contact-{{ $honeypot }}" name="{{ $honeypot }}" value="" tabindex="-1" autocomplete="off">
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="contact-name" class="font-medium">{{ $t('fields.name') }} *</label>
            <input type="text" id="contact-name" name="name" value="{{ old('name', auth()->user()?->name) }}" required autocomplete="name"
                   class="{{ $input }}" @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
            @error('name')<p id="contact-name-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="contact-email" class="font-medium">{{ $t('fields.email') }} *</label>
            <input type="email" id="contact-email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email"
                   class="{{ $input }}" @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror>
            @error('email')<p id="contact-email-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="contact-subject" class="font-medium">{{ $t('fields.subject') }}</label>
            <input type="text" id="contact-subject" name="subject" value="{{ old('subject', request('betreff')) }}" class="{{ $input }}">
            @error('subject')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        @if (config('moonshine-contact.order_number_field', true))
            <div>
                <label for="contact-order" class="font-medium">{{ $t('fields.order_number') }}</label>
                <input type="text" id="contact-order" name="order_number" value="{{ old('order_number', request('bestellung')) }}" class="{{ $input }}">
                @error('order_number')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
        @endif
    </div>

    <div>
        <label for="contact-message" class="font-medium">{{ $t('fields.message') }} *</label>
        <textarea id="contact-message" name="message" rows="7" required class="{{ $input }}"
                  @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message') }}</textarea>
        @error('message')<p id="contact-message-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="flex items-start gap-2">
            <input type="checkbox" name="privacy" value="1" class="mt-1" required @checked(old('privacy'))>
            <span>
                {{ $t('fields.privacy') }}
                @if ($privacyUrl)
                    <a href="{{ $privacyUrl }}" target="_blank" rel="noopener">{{ $t('privacy_link') }}</a>
                @endif
            </span>
        </label>
        @error('privacy')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>

    <button type="submit" class="rounded bg-gray-900 px-5 py-2 font-medium text-white">{{ $t('submit') }}</button>
</form>
