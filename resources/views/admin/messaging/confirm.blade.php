@extends('layouts.admin')

@php($overLimit = $estimate['recipients'] > $broadcastsLeft)

@section('title', __('Review SMS broadcast'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Send SMS'), 'url' => route('admin.messaging.compose')],
        ['label' => __('Review')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Review before sending')" :description="__('Nothing has been sent yet. Check who gets the message and the SMS credits it uses.')" />

    <div class="max-w-3xl">
        @if ($testMode)
            <div class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                {{ __('Test mode: messages are recorded in the log but not sent to any phone.') }}
            </div>
        @endif

        <h2 class="sr-only">{{ __('Summary') }}</h2>
        <dl class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="card kpi">
                <dt class="kpi-label">{{ __('Recipients') }}</dt>
                <dd class="kpi-value">{{ trans_choice(':count number|:count numbers', $estimate['recipients'], ['count' => number_format($estimate['recipients'])]) }}</dd>
                <dd class="kpi-note">
                    {{ $targetLabel }}.
                    @if ($estimate['duplicates'] > 0)
                        {{ trans_choice(':count repeated number gets only one copy.|:count repeated numbers get only one copy.', $estimate['duplicates'], ['count' => number_format($estimate['duplicates'])]) }}
                    @endif
                    @if ($estimate['invalid'] > 0)
                        {{ trans_choice(':count invalid number will be skipped.|:count invalid numbers will be skipped.', $estimate['invalid'], ['count' => number_format($estimate['invalid'])]) }}
                    @endif
                </dd>
            </div>
            <div class="card kpi">
                <dt class="kpi-label">{{ __('SMS credits') }}</dt>
                <dd class="kpi-value">{{ number_format($estimate['credits']) }}</dd>
                <dd class="kpi-note">
                    {{ trans_choice(':count number × :parts SMS each|:count numbers × :parts SMS each', $estimate['recipients'], ['count' => number_format($estimate['recipients']), 'parts' => $estimate['segments']]) }}
                    ({{ $estimate['encoding'] === 'gsm7' ? __('plain text, :length characters', ['length' => $estimate['length']]) : __('Nepali / Unicode, :length characters', ['length' => $estimate['length']]) }}).
                </dd>
            </div>
        </dl>

        <section class="card p-5 sm:p-6" aria-labelledby="message-heading">
            <h2 id="message-heading" class="card-title">{{ __('Message') }}</h2>
            <p class="mt-3 rounded-(--radius-control) bg-surface p-4 text-sm whitespace-pre-wrap text-ink">{{ $input['message'] }}</p>
            <p @class(['mt-4 text-sm', 'text-muted' => ! $overLimit, 'font-medium text-red-700' => $overLimit])>
                @if ($overLimit)
                    {{ __('Only :left of today\'s :limit broadcast SMS are left, so this cannot be sent today. Choose a smaller group or try again tomorrow.', ['left' => number_format($broadcastsLeft), 'limit' => number_format($dailyLimit)]) }}
                @else
                    {{ __('Broadcast SMS left today: :left of :limit.', ['left' => number_format($broadcastsLeft), 'limit' => number_format($dailyLimit)]) }}
                @endif
            </p>
        </section>

        <form method="POST" action="{{ route('admin.messaging.send') }}" x-data="{ saving: false }" @submit="saving = true">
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

            {{-- Same bar as x-admin.form-actions, which cannot disable its button over the daily limit. --}}
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" @disabled($overLimit || ! $gatewayReady) :disabled="saving || {{ $overLimit || ! $gatewayReady ? 'true' : 'false' }}">
                    <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" />
                    {{ __('Send to :recipients (:credits credits)', ['recipients' => trans_choice(':count number|:count numbers', $estimate['recipients'], ['count' => number_format($estimate['recipients'])]), 'credits' => number_format($estimate['credits'])]) }}
                </button>
                <a href="{{ route('admin.messaging.compose') }}" class="btn btn-ghost">{{ __('Back and edit') }}</a>
            </div>
        </form>
    </div>
@endsection
