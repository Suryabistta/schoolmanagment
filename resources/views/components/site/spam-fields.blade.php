{{-- Honeypot (hidden from people and screen readers) + signed form-start time. See App\Support\SpamGuard. --}}
<div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
    <label>{{ __('Leave this field empty') }} <input type="text" name="{{ \App\Support\SpamGuard::HONEYPOT }}" tabindex="-1" autocomplete="off"></label>
</div>
<input type="hidden" name="{{ \App\Support\SpamGuard::STARTED }}" value="{{ \App\Support\SpamGuard::token() }}">
