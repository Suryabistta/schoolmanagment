<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\SocialLink;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\SettingsService;
use App\Support\ColorContrast;
use App\Support\SchoolWeek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private SettingsService $settings,
        private MediaService $media,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'values' => $this->settings->all(),
            'social' => SocialLink::query()->pluck('url', 'platform'),
            'platforms' => SocialLink::PLATFORMS,
        ]);
    }

    public function update(UpdateSettingsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();
        if (isset($validated['weekly_off_days'])) {
            $validated['weekly_off_days'] = SchoolWeek::encode($validated['weekly_off_days']);
        }
        $adjusted = $this->makeColoursReadable($validated);
        $data = collect($validated)
            ->only(array_keys(SettingsService::DEFAULTS))
            ->except(['logo', 'favicon', 'share_image'])
            ->all();
        // Read by AttendanceService::lockDays(); only on the form when the attendance module is on.
        if (array_key_exists('attendance_lock_days', $validated)) {
            $data['attendance_lock_days'] = (string) $validated['attendance_lock_days'];
        }

        $oldFiles = [];
        foreach (['logo' => ['logos', 400], 'favicon' => ['logos', 512], 'share_image' => ['share', 1200]] as $field => [$folder, $width]) {
            if ($request->hasFile($field)) {
                $data[$field] = $field === 'favicon'
                    ? $this->media->storeFile($request->file($field), $folder)
                    : $this->media->storeImage($request->file($field), $folder, $width, 90);
                $oldFiles[] = $this->settings->get($field);
            } elseif ($request->boolean("remove_{$field}")) {
                $data[$field] = null;
                $oldFiles[] = $this->settings->get($field);
            }
        }

        DB::transaction(function () use ($data, $request) {
            $this->settings->set($data);

            $links = $request->socialLinks();
            SocialLink::whereNotIn('platform', array_keys($links))->delete();
            foreach (array_values(SocialLink::PLATFORMS) as $order => $platform) {
                if (isset($links[$platform])) {
                    SocialLink::updateOrCreate(['platform' => $platform], ['url' => $links[$platform], 'sort_order' => $order, 'is_active' => true]);
                }
            }
        });

        array_map($this->media->delete(...), $oldFiles);
        Cache::forget(school_cache_key('social_links'));
        $audit->log('settings.updated', null, array_keys($data));

        $response = redirect()->route('admin.settings.edit')->with('success', 'Settings saved.');

        return $adjusted ? $response->with('warning', implode(' ', $adjusted)) : $response;
    }

    /**
     * White text sits on the primary colour and the link colour is text on white: a colour too light
     * for that (WCAG AA, 4.5:1) is darkened just enough, keeping its hue, and the admin is told.
     *
     * @param  array<string, mixed>  $validated  colours are replaced in place
     * @return list<string> one message per colour that was changed
     */
    private function makeColoursReadable(array &$validated): array
    {
        $messages = [];
        foreach (['color_primary' => __('The primary colour'), 'color_secondary' => __('The link colour')] as $key => $label) {
            if (! isset($validated[$key]) || ColorContrast::readableWithWhite($validated[$key])) {
                continue;
            }
            $darker = ColorContrast::darkenForWhiteText($validated[$key]);
            $messages[] = __(':colour :from was too light to read with white text, so it was darkened to :to.', [
                'colour' => $label, 'from' => strtoupper($validated[$key]), 'to' => $darker,
            ]);
            $validated[$key] = $darker;
        }

        return $messages;
    }
}
