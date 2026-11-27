@extends('layouts.admin')

@php($overLimit = $estimate['recipients'] > $broadcastsLeft)

@section('title', __('Review SMS broadcast'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Compose SMS'), 'url' => route('admin.messaging.compose')],
        ['label' => __('Review')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Review before sending')" :description="__('Nothing has been sent yet. Check who gets the message and the SMS credits it uses.')" />

    @if ($testMode)
        <div class="mb-6 max-w-2xl rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            {{ __('Test mode: messages are recorded in the log but not sent to any phone.') }}
        </div>
    @endif

    <div class="max-w-2xl space-y-6">
        <section class="card p-6 space-y-5" aria-labelledby="summary-heading">
            <h2 id="summary-heading" class="sr-only">{{ __('Summary') }}</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-lg border border-border p-4">
                    <dt class="text-xs font-medium text-muted">{{ __('Recipients') }}</dt>
                    <dd class="mt-1 text-2xl font-bold text-ink">{{ trans_choice(':count number|:count numbers', $estimate['recipients'], ['count' => number_format($estimate['recipients'])]) }}</dd>
                    <dd class="mt-1 text-2xs text-muted">
                        {{ $targetLabel }}.
                        @if ($estimate['duplicates'] > 0)
                            {{ trans_choice(':count repeated number gets only one copy.|:count repeated numbers get only one copy.', $estimate['duplicates'], ['count' => number_format($estimate['duplicates'])]) }}
                        @endif
                        @if ($estimate['invalid'] > 0)
                            {{ trans_choice(':count invalid number will be skipped.|:count invalid numbers will be skipped.', $estimate['invalid'], ['count' => number_format($estimate['invalid'])]) }}
                        @endif
                    </dd>
                </div>
                <div class="rounded-lg border border-border p-4">
                    <dt class="text-xs font-medium text-muted">{{ __('SMS credits') }}</dt>
                    <dd class="mt-1 text-2xl font-bold text-ink">{{ number_format($estimate['credits']) }}</dd>
                    <dd class="mt-1 text-2xs text-muted">
                        {{ trans_choice(':count number × :parts SMS each|:count numbers × :parts SMS each', $estimate['recipients'], ['count' => number_format($estimate['recipients']), 'parts' => $estimate['segments']]) }}
                        ({{ $estimate['encoding'] === 'gsm7' ? __('plain text, :length characters', ['length' => $estimate['length']]) : __('Nepali / Unicode, :length characters', ['length' => $estimate['length']]) }}).
                    </dd>
                </div>
            </dl>

            <div>
                <p class="text-xs font-medium text-muted mb-1">{{ __('Message') }}</p>
                <p class="whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-sm text-ink">{{ $input['message'] }}</p>
            </div>

            <p @class(['text-xs', 'text-muted' => ! $overLimit, 'font-semibold text-rose-700' => $overLimit])>
                @if ($overLimit)
                    {{ __('Only :left of today\'s :limit broadcast SMS are left, so this cannot be sent today. Choose a smaller group or try again tomorrow.', ['left' => number_format($broadcastsLeft), 'limit' => number_format($dailyLimit)]) }}
                @else
                    {{ __('Broadcast SMS left today: :left of :limit.', ['left' => number_format($broadcastsLeft), 'limit' => number_format($dailyLimit)]) }}
                @endif
            </p>
        </section>

        <form method="POST" action="{{ route('admin.messaging.send') }}" class="flex flex-wrap items-center justify-end gap-3">
            @csrf
            <input type="hidden" name="target" value="{{ $input['target'] }}">
            <input type="hidden" name="purpose" value="{{ $input['purpose'] }}">
            @isset($input['class_id'])<input type="hidden" name="class_id" value="{{ $input['class_id'] }}">@endisset
            @foreach ($input['section_ids'] ?? [] as $sectionId)
                <input type="hidden" name="section_ids[]" value="{{ $sectionId }}">
            @endforeach
            {{-- Textareas keep line breaks exactly; the line break after the tag is dropped by the HTML parser. --}}
            @isset($input['custom_numbers'])<textarea name="custom_numbers" hidden>
{{ $input['custom_numbers'] }}</textarea>@endisset
            <textarea name="message" hidden>
{{ $input['message'] }}</textarea>
            <input type="hidden" name="expected_recipients" value="{{ $estimate['recipients'] }}">
            <input type="hidden" name="expected_credits" value="{{ $estimate['credits'] }}">

            <a href="{{ route('admin.messaging.compose') }}" class="btn btn-secondary">{{ __('Back and edit') }}</a>
            <button type="submit" class="btn btn-primary" @disabled($overLimit || ! $gatewayReady)>
                <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" />
                <span>{{ __('Send to :recipients (:credits credits)', ['recipients' => trans_choice(':count number|:count numbers', $estimate['recipients'], ['count' => number_format($estimate['recipients'])]), 'credits' => number_format($estimate['credits'])]) }}</span>
            </button>
        </form>
    </div>
@endsection
