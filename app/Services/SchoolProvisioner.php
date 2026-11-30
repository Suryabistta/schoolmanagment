<?php

namespace App\Services;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\GalleryCategory;
use App\Models\HomepageSection;
use App\Models\NoticeCategory;
use App\Models\Page;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;

/**
 * Creates a school with everything its website needs, and its first admin, in one transaction.
 * seedDefaults() is idempotent and never overwrites edits, so it is also safe to re-run on deploy.
 */
class SchoolProvisioner
{
    /** Settings a new school starts with that differ from SettingsService::DEFAULTS (which existing schools keep). */
    public const NEW_SCHOOL_SETTINGS = [
        // Hard-to-guess admission numbers, because the public fee lookup and the student app start from one.
        'admission_number_format' => 'random',
    ];

    public function __construct(private CurrentSchool $current) {}

    /**
     * @param  array{name: string, subdomain: string, plan_id?: ?int, status?: SchoolStatus, contact_email?: ?string}  $school
     * @param  array{name: string, email: string, password: string}|null  $admin
     */
    public function create(array $school, ?array $admin = null): School
    {
        return DB::transaction(function () use ($school, $admin) {
            $record = School::create([
                'status' => SchoolStatus::Active,
                ...$school,
                'subdomain' => strtolower($school['subdomain']),
            ]);

            $this->current->run($record, function () use ($record, $admin) {
                foreach (self::NEW_SCHOOL_SETTINGS as $key => $value) {
                    Setting::create(['key' => $key, 'value' => $value, 'group' => SettingsService::DEFAULTS[$key]['group'] ?? 'general']);
                }
                $this->seedDefaults($record);

                if ($admin) {
                    User::create([...$admin, 'role' => Role::SchoolAdmin, 'is_active' => true]);
                }
            });

            return $record;
        });
    }

    public function seedDefaults(School $school): void
    {
        $this->current->run($school, function () use ($school) {
            foreach (SettingsService::DEFAULTS as $key => $default) {
                Setting::firstOrCreate(['key' => $key], ['value' => $default['value'], 'group' => $default['group']]);
            }
            Setting::where('key', 'school_name')->where('value', SettingsService::DEFAULTS['school_name']['value'])
                ->update(['value' => $school->name]);

            foreach (NoticeCategory::DEFAULTS as $order => $name) {
                NoticeCategory::firstOrCreate(['name' => $name], ['sort_order' => $order]);
            }
            foreach (GalleryCategory::DEFAULTS as $order => $name) {
                GalleryCategory::firstOrCreate(['name' => $name], ['sort_order' => $order]);
            }
            foreach (HomepageSection::KEYS as $key) {
                HomepageSection::firstOrCreate(['key' => $key], ['is_active' => true]);
            }

            // Pages the site links to by slug; drafts for the school to write and publish.
            foreach ([
                Page::INTRODUCTION => [PageType::About, 'Our school'],
                Page::PRINCIPAL_MESSAGE => [PageType::About, "Principal's message"],
                Page::PRIVACY_POLICY => [PageType::General, 'Privacy policy'],
            ] as $slug => [$type, $title]) {
                Page::withTrashed()->firstOrCreate(['slug' => $slug], ['type' => $type, 'title' => $title, 'status' => PublishStatus::Draft]);
            }

            app(SettingsService::class)->flush();
        });
    }
}
