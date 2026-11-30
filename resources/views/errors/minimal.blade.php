{{-- Standalone error page: no database or settings, so it renders even when those fail. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #f8fafc; color: #1e293b; }
        main { max-width: 32rem; padding: 2rem 1rem; }
        p.code { color: #d6a84f; font-weight: 600; margin: 0; }
        h1 { color: #15365b; font-size: 1.75rem; margin: .5rem 0 1rem; }
        a { color: #2563eb; }
        p.desc { color: #475569; line-height: 1.55; margin: 0 0 1.5rem; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; }
        .btn { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 1.1rem; border-radius: .6rem; font-weight: 600; text-decoration: none; font-size: .95rem; }
        .btn-primary { background: #15365b; color: #fff; }
        .btn-secondary { border: 1px solid #cbd5e1; color: #1e293b; background: #fff; cursor: pointer; }
        a:focus-visible, button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    </style>
</head>
<body>
<main>
    <p class="code">@yield('code')</p>
    <h1>@yield('message')</h1>
    @php
        // A reason written for people (abort(403, '…')) is more useful than the generic text.
        $reason = isset($exception) ? trim((string) $exception->getMessage()) : '';
        $showReason = $reason !== '' && in_array((int) trim($__env->yieldContent('code')), [403, 422], true) && $reason !== 'This action is unauthorized.';
        $inAdmin = request()->is('admin', 'admin/*') || request()->attributes->get('platform_console');
    @endphp
    @if ($showReason)
        <p class="desc">{{ $reason }}</p>
    @elseif (trim($__env->yieldContent('description')) !== '')
        <p class="desc">@yield('description')</p>
    @endif
    <div class="actions">
        <button type="button" class="btn btn-secondary" data-history-back>{{ __('Go back') }}</button>
        <a class="btn btn-primary" href="{{ $inAdmin ? (request()->is('admin', 'admin/*') ? url('/admin') : url('/')) : url('/') }}">{{ $inAdmin ? __('Go to dashboard') : __('Go to homepage') }}</a>
    </div>
</main>
{{-- No app bundle here (the page must render even when the app is failing), so the one behaviour is wired inline, with the policy's nonce. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.querySelector('[data-history-back]')?.addEventListener('click', () => (history.length > 1 ? history.back() : location.assign('/')));
</script>
</body>
</html>
