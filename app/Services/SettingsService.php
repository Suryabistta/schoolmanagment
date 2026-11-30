<?php

namespace App\Services;

use App\Models\Setting;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school key/value settings, cached as one array per school to avoid per-key queries.
 */
class SettingsService
{
    public function __construct(private CurrentSchool $current) {}

    /**
     * Defaults used when a key has never been saved. Seeded by ProductionSeeder.
     *
     * @var array<string, array{group: string, value: ?string}>
     */
    public const DEFAULTS = [
        // General
        'school_name' => ['group' => 'general', 'value' => 'Our School'],
        'school_name_np' => ['group' => 'general', 'value' => null],
        'tagline' => ['group' => 'general', 'value' => 'Excellence in Education'],
        'tagline_np' => ['group' => 'general', 'value' => null],
        'description_np' => ['group' => 'general', 'value' => null],
        'footer_about_np' => ['group' => 'footer', 'value' => null],
        'description' => ['group' => 'general', 'value' => null],
        'established_year' => ['group' => 'general', 'value' => null],
        'date_display' => ['group' => 'general', 'value' => 'both'], // both | ad | bs
        'site_locale' => ['group' => 'general', 'value' => 'en'], // en | ne: default public website language
        // Parent ↔ teacher messages: teachers' phones are not buzzed in these hours (messages still arrive).
        'messages_quiet_from' => ['group' => 'general', 'value' => '20:00'],
        'messages_quiet_to' => ['group' => 'general', 'value' => '07:00'],
        'weekly_off_days' => ['group' => 'general', 'value' => '6'], // Carbon day numbers, see App\Support\SchoolWeek
        // sequential | random (App\Enums\AdmissionNumberFormat). Schools that existed before the choice keep
        // sequential; SchoolProvisioner::NEW_SCHOOL_SETTINGS starts new schools on random.
        'admission_number_format' => ['group' => 'general', 'value' => 'sequential'],
        // Contact
        'address' => ['group' => 'contact', 'value' => null],
        'phone' => ['group' => 'contact', 'value' => null],
        'phone_secondary' => ['group' => 'contact', 'value' => null],
        'email' => ['group' => 'contact', 'value' => null],
        'office_hours' => ['group' => 'contact', 'value' => 'Sun–Fri, 9:00 AM – 4:00 PM'],
        'map_embed_url' => ['group' => 'contact', 'value' => null],
        'admission_phone' => ['group' => 'contact', 'value' => null],
        'admission_email' => ['group' => 'contact', 'value' => null],
        'notification_email' => ['group' => 'contact', 'value' => null],
        // Branding
        'logo' => ['group' => 'branding', 'value' => null],
        'favicon' => ['group' => 'branding', 'value' => null],
        'color_primary' => ['group' => 'branding', 'value' => '#15365B'],
        'color_secondary' => ['group' => 'branding', 'value' => '#2563EB'],
        'color_accent' => ['group' => 'branding', 'value' => '#D6A84F'],
        // Footer
        'share_image' => ['group' => 'seo', 'value' => null],
        'google_site_verification' => ['group' => 'seo', 'value' => null],

        // App push notifications sent automatically when content goes live ('1' / '0').
        'push_auto_notices' => ['group' => 'push', 'value' => '1'],
        'push_auto_news' => ['group' => 'push', 'value' => '0'],
        'push_auto_events' => ['group' => 'push', 'value' => '1'],

        // The school's own feature switches ('1' / '0'), read through App\Services\SchoolFeatures. Staff check-in
        // starts off: it changes how staff attendance is recorded, so the office opts in.
        'feature_leave' => ['group' => 'features', 'value' => '1'],
        'feature_homework_submissions' => ['group' => 'features', 'value' => '1'],
        'feature_staff_checkin' => ['group' => 'features', 'value' => '0'],
        'feature_event_replies' => ['group' => 'features', 'value' => '1'],
        'feature_staff_alerts' => ['group' => 'features', 'value' => '1'],

        'footer_about' => ['group' => 'footer', 'value' => null],
        'copyright_text' => ['group' => 'footer', 'value' => null],
    ];

    /** @var array<int, array<string, mixed>> loaded settings per school id */
    private array $loaded = [];

    public function all(): array
    {
        $schoolId = $this->current->getOrFail()->id;

        if (isset($this->loaded[$schoolId])) {
            return $this->loaded[$schoolId];
        }

        $defaults = array_map(fn (array $d) => $d['value'], self::DEFAULTS);

        $stored = Cache::rememberForever($this->cacheKey($schoolId), function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });

        return $this->loaded[$schoolId] = array_merge($defaults, $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @param  array<string, ?string>  $values
     */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => self::DEFAULTS[$key]['group'] ?? 'general'],
            );
        }

        $this->flush();
    }

    public function flush(): void
    {
        $schoolId = $this->current->getOrFail()->id;
        Cache::forget($this->cacheKey($schoolId));
        unset($this->loaded[$schoolId]);
    }

    private function cacheKey(int $schoolId): string
    {
        return "school:{$schoolId}:settings";
    }
}
