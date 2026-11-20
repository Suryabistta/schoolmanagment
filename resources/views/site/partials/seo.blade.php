{{--
    Search and sharing tags for every public page. Child views can set:
      @section('title'), @section('meta_description'), @section('share_image') (URL or /storage path),
      @section('og_type') (default "website"), @section('robots', 'noindex').
    Structured data: @push('jsonld') with <x-site.json-ld :data="[...]" />.
--}}
@php
    $school = current_school();
    $description = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode(
        trim($__env->yieldContent('meta_description')) ?: (string) $site['description']
    )))), 160);

    // One canonical URL per page: primary domain, no filters or tracking parameters; page 2+ keeps its number.
    $page = (int) request()->query('page', 1);
    $canonical = trim($__env->yieldContent('canonical'))
        ?: public_url(request()->getPathInfo()).($page > 1 ? '?page='.$page : '');

    $noindex = ! config('seo.indexable')
        || ! empty($preview)
        || request()->filled('q')
        || trim($__env->yieldContent('robots')) === 'noindex';

    $shareImage = public_url(trim($__env->yieldContent('share_image')) ?: \App\Services\MediaService::url($site['share_image'] ?: $site['logo']));
    $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
@endphp
<title>{{ $fullTitle }}</title>
@if ($description)
    <meta name="description" content="{{ $description }}">
@endif
<meta name="robots" content="{{ $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
<link rel="canonical" href="{{ $canonical }}">
@if ($site['google_site_verification'] ?? null)
    <meta name="google-site-verification" content="{{ $site['google_site_verification'] }}">
@endif

<meta property="og:type" content="{{ $ogType }}">
<meta property="og:site_name" content="{{ $site['school_name'] }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="en_US">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
@if ($shareImage)
    <meta property="og:image" content="{{ $shareImage }}">
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="twitter:card" content="summary">
@endif

@if ($site['favicon'])
    <link rel="icon" type="image/png" href="{{ \App\Services\MediaService::url($site['favicon']) }}">
    <link rel="apple-touch-icon" href="{{ \App\Services\MediaService::url($site['favicon']) }}">
@endif
<meta name="theme-color" content="{{ $site['color_primary'] }}">

@if ($school && request()->routeIs('home'))
    <x-site.json-ld :data="\App\Support\StructuredData::school($site, $socialLinks ?? collect())" />
@endif
@stack('jsonld')
