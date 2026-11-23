<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\SocialLink;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\SettingsService;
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
        $data = collect($validated)
            ->only(array_keys(SettingsService::DEFAULTS))
            ->except(['logo', 'favicon', 'share_image'])
            ->all();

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

        return redirect()->route('admin.settings.edit')->with('success', 'Settings saved.');
    }
}
