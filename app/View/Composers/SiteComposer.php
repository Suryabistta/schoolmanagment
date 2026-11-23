<?php

namespace App\View\Composers;

use App\Models\Page;
use App\Models\SocialLink;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SiteComposer
{
    public function __construct(private SettingsService $settings, private CurrentSchool $current) {}

    public function compose(View $view): void
    {
        if ($view->offsetExists('site')) {
            return;
        }

        // Platform console: no school, so show platform branding with default colours.
        if (! $this->current->check()) {
            $view->with([
                'site' => [...array_map(fn ($d) => $d['value'], SettingsService::DEFAULTS), 'school_name' => config('app.name')],
                'socialLinks' => collect(),
                'privacyPublished' => false,
            ]);

            return;
        }

        $site = $this->settings->all();
        // Nepali site: the school's own Nepali wording where it entered one.
        if (app()->getLocale() === 'ne') {
            foreach (['school_name' => 'school_name_np', 'tagline' => 'tagline_np', 'description' => 'description_np', 'footer_about' => 'footer_about_np'] as $field => $ne) {
                if (filled($site[$ne] ?? null)) {
                    $site[$field] = $site[$ne];
                }
            }
        }

        $view->with([
            'site' => $site,
            // Cache plain arrays: Laravel 13 refuses to unserialize arbitrary classes from cache.
            'socialLinks' => SocialLink::hydrate(
                Cache::remember(school_cache_key('social_links'), 3600, fn () => SocialLink::active()->get()->map->getAttributes()->all())
            ),
            'privacyPublished' => Cache::remember(school_cache_key('privacy_page_published'), 3600,
                fn () => Page::published()->where('slug', Page::PRIVACY_POLICY)->exists()),
        ]);
    }
}
