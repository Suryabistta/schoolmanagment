<dl class="mt-8 space-y-5">
    @if ($site['address'])
        <div class="flex gap-4">
            <dt><x-heroicon-o-map-pin class="size-6 text-gold-ink" /><span class="sr-only">{{ __('Address') }}</span></dt>
            <dd class="text-ink">{{ $site['address'] }}</dd>
        </div>
    @endif
    @if ($site['phone'] || $site['phone_secondary'])
        <div class="flex gap-4">
            <dt><x-heroicon-o-phone class="size-6 text-gold-ink" /><span class="sr-only">{{ __('Phone') }}</span></dt>
            <dd class="space-y-1">
                @foreach (array_filter([$site['phone'], $site['phone_secondary']]) as $phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="block text-ink hover:text-brand">{{ $phone }}</a>
                @endforeach
            </dd>
        </div>
    @endif
    @if ($site['email'])
        <div class="flex gap-4">
            <dt><x-heroicon-o-envelope class="size-6 text-gold-ink" /><span class="sr-only">{{ __('Email') }}</span></dt>
            <dd><a href="mailto:{{ $site['email'] }}" class="break-all text-ink hover:text-brand">{{ $site['email'] }}</a></dd>
        </div>
    @endif
    @if ($site['office_hours'])
        <div class="flex gap-4">
            <dt><x-heroicon-o-clock class="size-6 text-gold-ink" /><span class="sr-only">{{ __('Office hours') }}</span></dt>
            <dd class="text-ink">{{ $site['office_hours'] }}</dd>
        </div>
    @endif
</dl>
