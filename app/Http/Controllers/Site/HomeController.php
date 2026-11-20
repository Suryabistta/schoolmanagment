<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AcademicProgram;
use App\Models\Achievement;
use App\Models\Event;
use App\Models\Facility;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Statistic;
use App\Models\Testimonial;
use App\Services\ModuleManager;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $sections = HomepageSection::query()->get()->keyBy('key');
        $modules = app(ModuleManager::class);
        // Homepage section → module it depends on. A section needs its module on AND its own switch on
        // (a missing row counts as on, so a fresh school shows everything that has content).
        $requires = [
            'programs' => 'academics', 'facilities' => 'facilities', 'achievements' => 'achievements',
            'events' => 'events', 'gallery' => 'gallery', 'testimonials' => 'testimonials', 'admission_cta' => 'admissions',
        ];
        $on = fn (string $key) => ($sections->get($key)?->is_active ?? true)
            && (! isset($requires[$key]) || $modules->enabled($requires[$key]));

        return view('site.home', [
            'sections' => $sections,
            'on' => $on,
            'slides' => HeroSlide::active()->get(),
            'principal' => $on('welcome') ? Page::published()->firstWhere('slug', Page::PRINCIPAL_MESSAGE) : null,
            'statistics' => $on('statistics') ? Statistic::active()->get() : collect(),
            'programs' => $on('programs') ? AcademicProgram::published()->ordered()->limit(4)->get() : collect(),
            'facilities' => $on('facilities') ? Facility::published()->ordered()->limit(6)->get() : collect(),
            'achievements' => $on('achievements')
                ? Achievement::published()->orderByDesc('is_highlighted')->ordered()->limit(4)->get()
                : collect(),
            'news' => $on('news_notices') && $modules->enabled('news') ? NewsArticle::published()->orderByDesc('is_featured')->orderByDesc('published_at')->with('category')->limit(3)->get() : collect(),
            'notices' => $on('news_notices') && $modules->enabled('notices') ? Notice::forListing()->current()->with('category')->limit(5)->get() : collect(),
            'events' => $on('events') ? Event::published()->upcoming()->limit(3)->get() : collect(),
            'galleryImages' => $on('gallery')
                ? GalleryImage::query()->where('type', 'image')
                    ->whereHas('album', fn ($q) => $q->published())
                    ->with('album:id,slug,title')
                    ->latest('id')->limit(6)->get()
                : collect(),
            'testimonials' => $on('testimonials') ? Testimonial::published()->ordered()->limit(6)->get() : collect(),
        ]);
    }
}
