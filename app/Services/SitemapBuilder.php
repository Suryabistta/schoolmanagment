<?php

namespace App\Services;

use App\Enums\PageType;
use App\Models\AcademicProgram;
use App\Models\Event;
use App\Models\Facility;
use App\Models\GalleryAlbum;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\Page;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Cache;

/**
 * The current school's sitemap: only published content, only sections whose module is on,
 * every URL on the school's primary domain. Cached for an hour and cleared when content changes
 * (ContentService), so scheduled news shows up within the hour without cron.
 */
class SitemapBuilder
{
    /** Google's limit is 50,000 URLs per file; a school site stays far below it. */
    private const PER_TYPE_LIMIT = 5000;

    public function __construct(private ModuleManager $modules) {}

    /** @return list<array{loc: string, lastmod: ?string}> */
    public function entries(): array
    {
        return Cache::remember(school_cache_key('sitemap'), 3600, fn () => $this->build());
    }

    public static function forget(): void
    {
        if (app(CurrentSchool::class)->check()) {
            Cache::forget(school_cache_key('sitemap'));
        }
    }

    private function build(): array
    {
        $urls = [];
        $add = function (string $routeName, mixed $params = [], $lastmod = null) use (&$urls) {
            $urls[] = [
                'loc' => public_url(route($routeName, $params, false)),
                'lastmod' => $lastmod?->toAtomString(),
            ];
        };

        // Section landing pages.
        $add('home');
        $add('about');
        $add('contact');
        foreach ([
            'academics' => 'academics.index', 'admissions' => 'admissions', 'team' => 'team',
            'facilities' => 'facilities.index', 'news' => 'news.index', 'notices' => 'notices.index',
            'events' => 'events.index', 'gallery' => 'gallery.index', 'achievements' => 'achievements',
        ] as $module => $route) {
            if ($this->modules->enabled($module)) {
                $add($route);
            }
        }

        // CMS pages: the route depends on the section they belong to. Admission pages live on /admissions.
        foreach (Page::published()->orderBy('id')->limit(self::PER_TYPE_LIMIT)->get(['id', 'slug', 'type', 'updated_at']) as $page) {
            match ($page->type) {
                PageType::About, PageType::Policy => $add('about.show', $page, $page->updated_at),
                PageType::Academic => $this->modules->enabled('academics') ? $add('academics.page', $page, $page->updated_at) : null,
                PageType::General => $add('page.show', $page, $page->updated_at),
                default => null,
            };
        }

        $sections = [
            'academics' => [AcademicProgram::class, 'academics.program'],
            'facilities' => [Facility::class, 'facilities.show'],
            'news' => [NewsArticle::class, 'news.show'],
            'notices' => [Notice::class, 'notices.show'],
            'events' => [Event::class, 'events.show'],
            'gallery' => [GalleryAlbum::class, 'gallery.show'],
        ];
        foreach ($sections as $module => [$model, $route]) {
            if (! $this->modules->enabled($module)) {
                continue;
            }
            $model::published()->latest('updated_at')->limit(self::PER_TYPE_LIMIT)->get(['id', 'slug', 'updated_at'])
                ->each(fn ($row) => $add($route, $row, $row->updated_at));
        }

        return $urls;
    }
}
