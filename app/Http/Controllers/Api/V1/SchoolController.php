<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PushMessage;
use App\Models\SocialLink;
use App\Services\MediaService;
use App\Services\ModuleManager;
use App\Services\Push\PushService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;

/** School profile: everything the app needs to brand itself and build its menu. */
class SchoolController extends ApiController
{
    public function __invoke(SettingsService $settings, ModuleManager $modules): JsonResponse
    {
        $s = $settings->all();
        $sections = ['academics', 'admissions', 'team', 'facilities', 'news', 'notices', 'events', 'gallery', 'achievements'];

        return response()->json(['data' => [
            'name' => $s['school_name'],
            'name_ne' => $s['school_name_np'],
            'tagline' => $s['tagline'],
            'description' => $s['description'],
            'established_year' => $s['established_year'] ? (int) $s['established_year'] : null,
            'logo_url' => public_url(MediaService::url($s['logo'])),
            'icon_url' => public_url(MediaService::url($s['favicon'])),
            'colors' => ['primary' => $s['color_primary'], 'secondary' => $s['color_secondary'], 'accent' => $s['color_accent']],
            'date_display' => $s['date_display'],
            'timezone' => 'Asia/Kathmandu',
            'contact' => [
                'address' => $s['address'],
                'phone' => $s['phone'],
                'phone_secondary' => $s['phone_secondary'],
                'email' => $s['email'],
                'office_hours' => $s['office_hours'],
                'admission_phone' => $s['admission_phone'] ?: $s['phone'],
                'admission_email' => $s['admission_email'] ?: $s['email'],
            ],
            'social' => SocialLink::active()->get(['platform', 'url'])->map->only('platform', 'url')->values(),
            'website_url' => public_url('/'),
            // Sections switched on for this school; the app hides the rest.
            'modules' => array_values(array_filter($sections, fn ($m) => $modules->enabled($m))),
            // FCM topics the app subscribes to (user may opt out per channel; "announcements" should stay on).
            'push' => $modules->enabled('push') ? [
                'topics' => collect(PushMessage::CHANNELS)
                    ->keys()
                    ->filter(fn ($c) => $c === 'announcements' || $modules->enabled($c))
                    ->mapWithKeys(fn ($c) => [$c => PushService::topic(current_school(), $c)]),
            ] : null,
        ]]);
    }
}
