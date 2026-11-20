@props(['site'])
@php
    // Values are validated as #RRGGBB on save; re-checked here before output into CSS.
    $hex = fn ($v, $fallback) => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $v) ? $v : $fallback;
@endphp
<style>
    :root {
        --brand-primary: {{ $hex($site['color_primary'] ?? null, '#15365B') }};
        --brand-secondary: {{ $hex($site['color_secondary'] ?? null, '#2563EB') }};
        --brand-accent: {{ $hex($site['color_accent'] ?? null, '#D6A84F') }};
    }
</style>
