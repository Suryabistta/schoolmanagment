<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * The school's own on/off switches for optional parts of a module (Admin → Settings → App & features).
 * The platform's modules decide what a school has (ModuleManager); inside a module the school chooses these.
 * A switch counts only while all its modules are on, and its value is a setting ('1' / '0', defaults in
 * SettingsService::DEFAULTS). A feature that is off behaves like a module that is off: its app endpoints
 * answer 404 "This school does not use this feature." and the app hides it (PortalAccess::features() sends
 * the keys that are on). Nothing saved is deleted, and what someone still has to act on keeps working:
 * deciding leave already asked for, teachers checking photos already sent. docs/04-API.md lists each switch.
 */
class SchoolFeatures
{
    /** Parents and staff ask for leave from the app. */
    public const LEAVE = 'leave';

    /** Students and parents send photos of finished homework from the app. */
    public const HOMEWORK_SUBMISSIONS = 'homework_submissions';

    /** Staff check themselves in and out from their phone (StaffCheckIn). Off until the office opts in. */
    public const STAFF_CHECKIN = 'staff_checkin';

    /** Parents reply Going / Maybe / Not going to the school's events from the app. */
    public const EVENT_REPLIES = 'event_replies';

    /** Phone alerts to staff: a new inquiry, a deposit to approve, a leave request (StaffAlerts). */
    public const STAFF_ALERTS = 'staff_alerts';

    /**
     * Each switch: the setting that holds it and the modules it belongs to.
     *
     * @var array<string, array{setting: string, modules: list<string>}>
     */
    public const SWITCHES = [
        self::LEAVE => ['setting' => 'feature_leave', 'modules' => ['attendance']],
        self::HOMEWORK_SUBMISSIONS => ['setting' => 'feature_homework_submissions', 'modules' => ['homework']],
        self::STAFF_CHECKIN => ['setting' => 'feature_staff_checkin', 'modules' => ['attendance', 'staff']],
        self::EVENT_REPLIES => ['setting' => 'feature_event_replies', 'modules' => ['events']],
        self::STAFF_ALERTS => ['setting' => 'feature_staff_alerts', 'modules' => ['push']],
    ];

    /** Switches the app shows or hides screens for, sent with the modules in `features` (staff alerts have no screen). */
    public const APP = [self::LEAVE, self::HOMEWORK_SUBMISSIONS, self::STAFF_CHECKIN, self::EVENT_REPLIES];

    public function __construct(private ModuleManager $modules, private SettingsService $settings) {}

    /** The feature's modules are on and the school has not switched it off. */
    public function enabled(string $feature): bool
    {
        return $this->available($feature) && $this->settings->get(self::settingKey($feature)) === '1';
    }

    /** The school has every module the feature needs, so Settings offers its switch. */
    public function available(string $feature): bool
    {
        foreach (self::SWITCHES[$feature]['modules'] ?? throw new InvalidArgumentException("Unknown feature [{$feature}].") as $module) {
            if (! $this->modules->enabled($module)) {
                return false;
            }
        }

        return true;
    }

    /** 404 when the feature is off, like a module the school does not have. */
    public function require(string $feature): void
    {
        abort_unless($this->enabled($feature), 404, 'This school does not use this feature.');
    }

    /** @return list<string> the app's feature keys that are on */
    public function forApp(): array
    {
        return array_values(array_filter(self::APP, fn (string $feature) => $this->enabled($feature)));
    }

    /** @return array<string, string> feature key => setting key, for the switches Settings offers */
    public function availableSettings(): array
    {
        $available = array_filter(array_keys(self::SWITCHES), fn (string $feature) => $this->available($feature));

        return array_combine($available, array_map(self::settingKey(...), $available));
    }

    public static function settingKey(string $feature): string
    {
        return self::SWITCHES[$feature]['setting'] ?? throw new InvalidArgumentException("Unknown feature [{$feature}].");
    }
}
