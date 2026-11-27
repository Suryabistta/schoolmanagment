<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | {{ __(':school admin', ['school' => $site['school_name']]) }}</title>
    <x-brand-style :site="$site" />
    @vite(['resources/css/admin.css'])
</head>
<body class="grid min-h-screen place-items-center px-4 py-10">
    <main class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <p class="text-lg font-semibold text-brand">{{ $site['school_name'] }}</p>
            <p class="text-sm text-muted">{{ current_school() ? __('Website administration') : __('Platform console') }}</p>
        </div>
        <div class="panel p-6 shadow-(--shadow-card) sm:p-8">
            @if (session('status'))
                <div class="mb-5 rounded-(--radius-control) bg-emerald-50 px-3 py-2 text-sm text-emerald-800" role="status">{{ __(session('status')) }}</div>
            @endif
            @yield('content')
        </div>
        @if (current_school())
            <p class="mt-6 text-center text-sm"><a href="{{ route('home') }}" class="text-muted hover:text-ink">{{ __('Back to website') }}</a></p>
        @endif
    </main>
</body>
</html>
