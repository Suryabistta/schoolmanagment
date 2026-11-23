@extends('layouts.site')

@section('title', __('Contact Us'))

@section('content')
    <x-site.page-header :title="__('Contact Us')" :intro="__('Call, email or visit us. The school office is happy to help.')" :crumbs="[['label' => __('Contact Us'), 'url' => route('contact')]]" />

    <div class="container-site grid gap-12 py-12 sm:py-16 lg:grid-cols-2 lg:gap-16">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-brand">{{ __('Get in touch') }}</h2>
            @include('site.partials.contact-details')
            @if ($socialLinks->isNotEmpty())
                <div class="mt-10">
                    <p class="text-sm font-semibold text-ink">{{ __('Follow the school') }}</p>
                    <ul class="mt-3 flex gap-2">
                        @foreach ($socialLinks as $link)
                            <li><a href="{{ $link->url }}" target="_blank" rel="noopener" class="grid size-11 place-items-center rounded-full border border-line bg-white text-brand hover:border-brand" aria-label="{{ ucfirst($link->platform) }}"><x-social-icon :platform="$link->platform" class="size-5" /></a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        @php $bag = $errors->getBag('contact'); @endphp
        <form method="POST" action="{{ route('contact.store') }}" class="relative rounded-(--radius-card) border border-line bg-white p-5 sm:p-8"
              x-data="{ sending: false }" @submit="sending = true" novalidate>
            @csrf
            <x-site.spam-fields />
            <h2 class="text-2xl font-semibold tracking-tight text-brand">{{ __('Send us a message') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('We usually reply within two working days.') }}</p>
            @if ($bag->any())
                <div class="mt-5 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert" tabindex="-1" x-init="$el.focus()">
                    {{ $bag->first('form') ?: 'Please check the highlighted fields.' }}
                </div>
            @endif
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2"><x-site.form-field bag="contact" name="name" :label="__('Your name')" autocomplete="name" required maxlength="100" /></div>
                <x-site.form-field bag="contact" name="email" :label="__('Email')" type="email" autocomplete="email" maxlength="150" />
                <x-site.form-field bag="contact" name="phone" :label="__('Phone')" type="tel" autocomplete="tel" inputmode="tel" maxlength="20" placeholder="98XXXXXXXX" />
                <p class="-mt-3 text-xs text-muted sm:col-span-2">{{ __('Give at least one so we can reply.') }}</p>
                <div class="sm:col-span-2"><x-site.form-field bag="contact" name="subject" :label="__('Subject')" required maxlength="150" /></div>
                <div class="sm:col-span-2"><x-site.form-field bag="contact" name="message" :label="__('Message')" type="textarea" required minlength="10" maxlength="3000" /></div>
            </div>
            <button type="submit" class="btn btn-primary mt-6 w-full sm:w-auto" :disabled="sending">
                <span x-show="!sending">{{ __('Send message') }}</span><span x-show="sending" x-cloak>{{ __('Sending…') }}</span>
            </button>
        </form>
    </div>
    @if ($site['map_embed_url'])
        <div class="container-site pb-16">
            <iframe src="{{ $site['map_embed_url'] }}" title="{{ __('Map showing the location of :school', ['school' => $site['school_name']]) }}" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade" class="aspect-[16/7] min-h-72 w-full rounded-(--radius-card) border border-line"></iframe>
        </div>
    @endif
@endsection
