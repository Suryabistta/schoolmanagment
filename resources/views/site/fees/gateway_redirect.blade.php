<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Redirecting to Payment Gateway...</title>
</head>
<body style="font-family: system-ui, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background-color: #f8fafc;">
    <div style="text-align: center; max-width: 400px; padding: 2rem; background: white; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
        <h2 style="margin: 0 0 1rem; color: #0f172a;">Redirecting to Payment Gateway...</h2>
        <p style="color: #64748b; font-size: 0.875rem; margin-bottom: 1.5rem;">Please wait while we redirect you to complete your secure payment. Do not refresh or go back.</p>

        <form id="gateway-form" method="{{ $redirect->method }}" action="{{ $redirect->url }}">
            @foreach ($redirect->fields as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <button type="submit" style="background: #1e3a8a; color: white; border: none; padding: 0.625rem 1.25rem; border-radius: 6px; font-weight: 600; cursor: pointer;">
                Click here if you are not redirected automatically
            </button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('gateway-form').submit();
        });
    </script>
</body>
</html>
