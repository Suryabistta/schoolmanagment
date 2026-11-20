{{-- Standalone error page: no database or settings, so it renders even when those fail. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #f8fafc; color: #1e293b; }
        main { max-width: 32rem; padding: 2rem 1rem; }
        p.code { color: #d6a84f; font-weight: 600; margin: 0; }
        h1 { color: #15365b; font-size: 1.75rem; margin: .5rem 0 1rem; }
        a { color: #2563eb; }
    </style>
</head>
<body>
<main>
    <p class="code">@yield('code')</p>
    <h1>@yield('message')</h1>
    <p><a href="/">Return to the homepage</a></p>
</main>
</body>
</html>
