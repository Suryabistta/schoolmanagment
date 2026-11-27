@extends('layouts.console')

@section('title', __('Announcements'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Announcements')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Announcements')" :description="__('Shown at the top of every school\'s admin panel until they end.')" />

    <form method="POST" action="{{ route('console.announcements.store') }}" class="card mb-8 grid max-w-3xl grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
        @csrf
        <h2 class="form-section-title sm:col-span-2">{{ __('New announcement') }}</h2>
        <div class="sm:col-span-2"><label for="a-title" class="form-label required">{{ __('Title') }}</label><input id="a-title" name="title" maxlength="150" required class="form-input" value="{{ old('title') }}" placeholder="{{ __('Scheduled maintenance on Saturday 6–8 AM') }}"></div>
        <div class="sm:col-span-2"><label for="a-body" class="form-label required">{{ __('Message') }}</label><textarea id="a-body" name="body" rows="3" maxlength="1000" required class="form-input">{{ old('body') }}</textarea></div>
        <div><label for="a-level" class="form-label">{{ __('Type') }}</label><select id="a-level" name="level" class="form-select w-full"><option value="info">{{ __('Information') }}</option><option value="warning">{{ __('Warning') }}</option></select></div>
        <x-admin.date-field name="ends_at" id="a-ends" :label="__('Show until (optional)')" :time="true" />
        <label class="flex items-start gap-3 sm:col-span-2">
            <input type="checkbox" name="email" value="1" class="mt-0.5 size-4 rounded border-slate-300 text-brand focus:ring-link/30">
            <span class="text-sm font-medium text-ink">{{ __('Also email every school admin') }}</span>
        </label>
        @if ($errors->any())<p class="form-error sm:col-span-2">{{ $errors->first() }}</p>@endif
        <div class="sm:col-span-2"><button class="btn btn-primary"><x-heroicon-o-megaphone class="size-4" aria-hidden="true" /> {{ __('Publish') }}</button></div>
    </form>

    @if ($announcements->isEmpty())
        <x-admin.empty :title="__('No announcements yet')" icon="megaphone" />
    @else
        <ul class="card divide-y divide-line-soft">
            @foreach ($announcements as $a)
                <li class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                    <div class="min-w-0 flex-1 basis-80">
                        <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-ink">
                            {{ $a->title }}
                            <span @class(['badge', 'badge-warning' => $a->level === 'warning', 'badge-info' => $a->level !== 'warning'])>{{ $a->level === 'warning' ? __('Warning') : __('Information') }}</span>
                        </p>
                        <p class="mt-1 text-sm text-muted">{{ $a->body }}</p>
                        <p class="mt-1 text-xs text-muted">{{ \App\Support\NepaliDate::format($a->created_at, withTime: true) }} · {{ $a->ends_at ? ($a->ends_at->isPast() ? __('Ended') : __('Until :date', ['date' => \App\Support\NepaliDate::format($a->ends_at, withTime: true)])) : __('No end date') }}</p>
                    </div>
                    <form method="POST" action="{{ route('console.announcements.destroy', $a) }}" data-confirm="{{ __('Remove this announcement?') }}">@csrf @method('DELETE')<button class="link-action text-red-700">{{ __('Remove') }}</button></form>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $announcements->links() }}</div>
    @endif
@endsection
