{{-- Delivery state of one sms_logs row; the error (if any) shows on hover. --}}
@php
    [$label, $classes] = match ($log->status) {
        'sent' => [__('Sent'), 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'queued' => [__('Queued'), 'bg-slate-100 text-slate-700 border-slate-200'],
        'sending' => [__('Sending'), 'bg-blue-50 text-blue-700 border-blue-200'],
        'skipped' => [__('Not sent'), 'bg-amber-50 text-amber-800 border-amber-200'],
        default => [__('Failed'), 'bg-rose-50 text-rose-700 border-rose-200'],
    };
@endphp
<span class="inline-flex items-center rounded-full border px-2 py-0.5 text-2xs font-bold {{ $classes }}" @if ($log->error_message) title="{{ $log->error_message }}" @endif>
    {{ $label }}
</span>
