{{-- Delivery state of one sms_logs row; the error (if any) shows on hover. --}}
@php
    [$label, $tone] = match ($log->status) {
        'sent' => [__('Sent'), 'badge-success'],
        'queued' => [__('Queued'), 'badge-neutral'],
        'sending' => [__('Sending'), 'badge-info'],
        'skipped' => [__('Not sent'), 'badge-warning'],
        default => [__('Failed'), 'badge-danger'],
    };
@endphp
<span class="badge {{ $tone }}" @if ($log->error_message) title="{{ $log->error_message }}" @endif>{{ $label }}</span>
