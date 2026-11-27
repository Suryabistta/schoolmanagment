<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Redirecting to Payment Gateway...') }}</title>
</head>
<body style="font-family: system-ui, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background-color: #f8fafc;">
    <div style="text-align: center; width: calc(100% - 2rem); max-width: 400px; box-sizing: border-box; padding: 2rem; background: white; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
        @if (! empty($testMode))
            <p role="alert" style="margin: 0 0 1rem; padding: 0.75rem; border: 2px solid #fbbf24; border-radius: 6px; background: #fffbeb; color: #78350f; font-size: 0.875rem;">
                <strong>{{ __('TEST MODE') }}</strong> {{ __('This is a test payment: no real money is collected.') }}
            </p>
        @endif
        <h2 style="margin: 0 0 1rem; color: #0f172a;">{{ __('Redirecting to Payment Gateway...') }}</h2>
        <p style="color: #64748b; font-size: 0.875rem; margin-bottom: 1.5rem;">{{ __('Please wait while we redirect you to complete your secure payment. Do not refresh or go back.') }}</p>

        <form id="gateway-form" method="{{ $redirect->method }}" action="{{ $redirect->url }}">
            @foreach ($redirect->fields as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <button type="submit" style="background: #1e3a8a; color: white; border: none; padding: 0.625rem 1.25rem; border-radius: 6px; font-weight: 600; cursor: pointer;">
                {{ __('Click here if you are not redirected automatically') }}
            </button>
        </form>
    </div>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('gateway-form').submit();
        });
    </script>
</body>
</html>
