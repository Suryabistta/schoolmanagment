@extends('layouts.admin')

@section('title', __('App notifications'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('App notifications')]]" />@endsection

@php
    $autoLabels = [
        'push_auto_notices' => [__('When a notice is published'), __('Exam routines, holidays, fee reminders.')],
        'push_auto_news' => [__('When a news article is published'), __('Off by default: news is less urgent.')],
        'push_auto_events' => [__('When an event is published'), __('Sports week, parents\' meetings.')],
    ];
    $statusClasses = [
        'sent' => 'badge-success',
        'failed' => 'badge-danger',
        'skipped' => 'badge-warning',
        'pending' => 'badge-neutral',
    ];
    // "pending": saved and waiting for the queue worker, which sends it to Firebase within moments.
    $statusLabels = ['sent' => __('Sent'), 'failed' => __('Failed'), 'skipped' => __('Not sent'), 'pending' => __('Queued')];
@endphp

@section('content')
    <x-admin.page-header :title="__('App notifications')" :description="__('Alerts that appear on parents\' and students\' phones through the school app.')" />

    @unless ($configured)
        <p class="mb-6 flex items-start gap-2 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
            <x-heroicon-o-exclamation-triangle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            {{ __('Push notifications are not set up on the server yet. Messages are saved here but not delivered. Ask the platform team to add the Firebase key.') }}
        </p>
    @endunless

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.push.store') }}" enctype="multipart/form-data" class="panel space-y-5 p-5 sm:p-6"
                  x-data="{ title: @js(old('title', '')), body: @js(old('body', '')), link: @js(old('link_url', '')), image: null, audience: @js(old('audience', '')), sending: false }" @submit="sending = true">
                @csrf
                <div>
                    <h2 class="card-title">{{ __('Send an announcement') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __("For urgent news that can't wait, such as a closure for heavy rain or a bandh. Send it to everyone, or only to parents of one class. You can send :count more today.", ['count' => $remaining]) }}</p>
                </div>
                <div>
                    <x-admin.field name="title" :label="__('Title')" x-model="title" maxlength="65" required :placeholder="__('School closed tomorrow')" />
                    <p class="form-help text-right tabular-nums" x-text="title.length + ' / 65'"></p>
                </div>
                <div>
                    <x-admin.textarea name="body" :label="__('Message')" x-model="body" rows="3" maxlength="240" required :placeholder="__('Due to heavy rainfall, the school will remain closed on Monday. Classes resume on Tuesday.')" />
                    <p class="form-help text-right tabular-nums" x-text="body.length + ' / 240'"></p>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field name="link_url" :label="__('Link (optional)')" type="url" x-model="link" maxlength="500" placeholder="https://…"
                                   :help="__('Opened when the parent taps the notification, e.g. a form or a news page.')" />
                    <div>
                        <label for="f-image" class="form-label">{{ __('Image (optional)') }}</label>
                        <input id="f-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="form-input py-1.5 text-muted file:mr-3 file:rounded-(--radius-control) file:border-0 file:bg-brand-50 file:px-3 file:py-1 file:text-sm file:font-medium file:text-brand"
                               @change="const f = $event.target.files[0]; image = f ? URL.createObjectURL(f) : null">
                        <p class="form-help">{{ __('JPG, PNG or WebP, up to 2 MB. Shown inside the notification.') }}</p>
                        @error('image')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    @if ($audiences)
                        <div class="sm:col-span-2">
                            <label for="f-audience" class="form-label">{{ __('Send to') }}</label>
                            <select id="f-audience" name="audience" class="form-input" x-model="audience">
                                <option value="">{{ __('Everyone with the app') }}</option>
                                @foreach ($audiences as $value => $label)
                                    <option value="{{ $value }}">{{ __('Parents of :class', ['class' => $label]) }}</option>
                                @endforeach
                            </select>
                            @error('audience')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endif
                </div>

                <div class="rounded-(--radius-control) bg-surface p-4" aria-hidden="true">
                    <p class="mb-2 text-xs text-muted">{{ __('Preview') }}</p>
                    <div class="max-w-sm overflow-hidden rounded-xl bg-white ring-1 ring-line-soft">
                        <div class="p-3">
                            <p class="truncate text-sm font-semibold text-ink" x-text="title || @js(__('Title'))"></p>
                            <p class="line-clamp-3 text-sm text-muted" x-text="body || @js(__('Your message'))"></p>
                            <p x-show="link" x-cloak class="mt-1 truncate text-xs text-link" x-text="link"></p>
                        </div>
                        <img x-show="image" x-cloak :src="image" alt="" class="max-h-48 w-full object-cover">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-line-soft pt-5">
                    <button type="submit" class="btn btn-primary" :disabled="sending || {{ $remaining ? 'false' : 'true' }}"
                            @click="if (!confirm(audience ? @js(__('Send this to parents of the chosen class? This cannot be undone.')) : @js(__('Send this to everyone with the school app? This cannot be undone.')))) $event.preventDefault()">
                        <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" /> {{ __('Send to app') }}
                    </button>
                </div>
            </form>

            <section>
                <h2 class="card-title mb-3">{{ __('History') }}</h2>
                @if ($messages->isEmpty())
                    <x-admin.empty :title="__('No notifications yet')" icon="bell">{{ __('Notifications appear here as they are sent.') }}</x-admin.empty>
                @else
                    <x-admin.table>
                        <x-slot:head>
                            <tr>
                                <th class="px-4 py-3 font-medium">{{ __('Message') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Type') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('When') }}</th>
                            </tr>
                        </x-slot:head>
                        @foreach ($messages as $message)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="block font-medium text-ink">{{ $message->title }}</span>
                                    <span class="block max-w-md truncate text-xs text-muted">{{ $message->body }}</span>
                                    @if ($message->link_url)<a href="{{ $message->link_url }}" target="_blank" rel="noopener" class="mt-1 block max-w-md truncate text-xs text-link hover:underline">{{ $message->link_url }}</a>@endif
                                    @if ($message->imageUrl())<img src="{{ $message->imageUrl() }}" alt="" class="mt-2 h-14 w-24 rounded object-cover">@endif
                                    @if ($message->error && $message->status !== 'sent')<span class="mt-1 block text-xs text-red-700">{{ $message->error }}</span>@endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted">
                                    {{ __(\App\Models\PushMessage::CHANNELS[$message->channel] ?? $message->channel) }}
                                    <span class="block text-xs">{{ $message->sender ? __('by :name', ['name' => $message->sender->name]) : __('Automatic') }}</span>
                                    @unless ($message->isForEveryone())<span class="block text-xs text-ink">{{ __('To :audience', ['audience' => $message->audienceLabel()]) }}</span>@endunless
                                </td>
                                <td class="px-4 py-3"><span class="badge {{ $statusClasses[$message->status] ?? '' }}">{{ $statusLabels[$message->status] ?? $message->status }}</span></td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted" title="{{ \App\Support\NepaliDate::format($message->created_at, 'both', true) }}">{{ $message->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                    <div class="mt-6">{{ $messages->links() }}</div>
                @endif
            </section>
        </div>

        <form method="POST" action="{{ route('admin.push.settings') }}" class="panel space-y-5 self-start p-5">
            @csrf
            @method('PUT')
            <div>
                <h2 class="card-title">{{ __('Send automatically') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Each item is announced once, when it goes live, including items scheduled for later.') }}</p>
            </div>
            @forelse ($auto as $key => $on)
                <x-admin.checkbox :name="$key" :label="$autoLabels[$key][0]" :checked="$on" :help="$autoLabels[$key][1]" />
            @empty
                <p class="text-sm text-muted">{{ __('Notices, news and events are switched off for this school.') }}</p>
            @endforelse
            @if ($auto->isNotEmpty())
                <button type="submit" class="btn btn-secondary">{{ __('Save') }}</button>
            @endif
        </form>
    </div>
@endsection
