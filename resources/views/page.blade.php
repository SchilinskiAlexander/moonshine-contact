@extends($layout)

@section('title', __('moonshine-contact::contact.title'))

@section('content')
    <div class="max-w-2xl">
        <h1 class="mb-2 text-2xl font-bold">{{ __('moonshine-contact::contact.title') }}</h1>
        <p class="mb-6 text-gray-700">{{ __('moonshine-contact::contact.intro') }}</p>

        @include('moonshine-contact::form')
    </div>
@endsection
