@extends('layouts.site')

@section('title', __('Our Team'))

@section('content')
    <x-site.page-header :title="__('Our Team')" :intro="__('The teachers and staff who guide our students every day.')" :crumbs="[['label' => __('Our Team'), 'url' => route('team')]]" />

    <div class="container-site space-y-20 py-14 sm:py-16">
        @forelse ($groups as $group)
            <section aria-labelledby="group-{{ $group['group']->value }}">
                <h2 id="group-{{ $group['group']->value }}" class="text-2xl font-semibold tracking-tight text-brand">{{ __($group['group']->label()) }}</h2>
                <ul data-reveal-group @class([
                    'mt-8 grid gap-y-10 sm:grid-cols-2 sm:gap-x-6',
                    'lg:grid-cols-3' => $group['group'] === \App\Enums\TeamGroup::Leadership,
                    'grid-cols-2 gap-x-4 lg:grid-cols-4' => $group['group'] !== \App\Enums\TeamGroup::Leadership,
                ])>
                    @foreach ($group['members'] as $person)
                        @include('site.partials.person', ['person' => $person])
                    @endforeach
                </ul>
            </section>
        @empty
            <x-site.empty :title="__('Staff profiles will be published soon')" icon="user-group" />
        @endforelse
    </div>
@endsection
