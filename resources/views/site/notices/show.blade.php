@extends('layouts.site')

@section('title', $notice->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $notice->description), 160))

@section('content')
    <x-site.page-header :title="$notice->title" :crumbs="[['label' => __('Notices'), 'url' => route('notices.index')], ['label' => \Illuminate\Support\Str::limit($notice->title, 40), 'url' => url()->current()]]">
        <p class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-white/80">
            <span>{{ __('Published') }} <x-site.date :date="$notice->published_at" /></span>
            @if ($notice->category)<span class="rounded-full bg-white/12 px-2.5 py-0.5 font-medium text-white ring-1 ring-white/20 ring-inset">{{ $notice->category->name }}</span>@endif
            @if ($notice->expires_at)
                <span @class(['rounded-full bg-red-50 px-2.5 py-0.5 font-medium text-red-800' => $notice->isExpired()])>{{ $notice->isExpired() ? __('Expired') : __('Valid until') }} <x-site.date :date="$notice->expires_at" /></span>
            @endif
        </p>
    </x-site.page-header>

    <div class="container-site grid gap-12 py-12 sm:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-16">
        <div>
            @if ($notice->isExpired())
                <p class="mb-8 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ __('This notice has expired and is kept for reference.') }}</p>
            @endif
            <x-site.rich-text :html="$notice->description" />
            @if ($notice->attachment)
                <div class="mt-10 flex flex-col gap-4 rounded-(--radius-card) border border-line bg-white p-5 sm:flex-row sm:items-center">
                    <x-heroicon-o-document-text class="size-10 shrink-0 text-gold-ink" aria-hidden="true" />
                    <div class="flex-1">
                        <p class="font-medium text-ink">{{ __('Notice document (PDF)') }}</p>
                        <p class="text-sm text-muted">{{ __('Download to read or print the official notice.') }}</p>
                    </div>
                    <a href="{{ route('notices.download', $notice) }}" class="btn btn-primary"><x-heroicon-o-arrow-down-tray class="size-5" aria-hidden="true" /> {{ __('Download PDF') }}</a>
                </div>
            @endif
        </div>
        @if ($recent->isNotEmpty())
            <aside aria-label="{{ __('Recent notices') }}">
                <p class="text-sm font-semibold text-ink">{{ __('Recent notices') }}</p>
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($recent as $item)
                        <li class="py-3">
                            <a href="{{ route('notices.show', $item) }}" class="text-sm font-medium text-ink hover:text-brand">{{ $item->title }}</a>
                            <x-site.date :date="$item->published_at" class="mt-0.5 block text-xs text-muted" />
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('notices.index') }}" class="mt-3 inline-block text-sm font-semibold text-link hover:underline">{{ __('All notices') }}</a>
            </aside>
        @endif
    </div>
@endsection
