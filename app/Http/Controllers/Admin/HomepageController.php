<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomepageRequest;
use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\Statistic;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomepageController extends Controller
{
    /** Section key → [label, module it needs (null = always available), description]. */
    public const SECTIONS = [
        'welcome' => ['Welcome and principal', null, 'Introduction text, with the principal\'s photo and message from Pages.'],
        'statistics' => ['Statistics', null, 'Numbers such as students and teachers. Edit them below.'],
        'programs' => ['Academic programs', 'academics', 'Up to four published programs.'],
        'why_choose' => ['Why choose us', null, 'Reasons listed below.'],
        'facilities' => ['Facilities', 'facilities', 'Up to six published facilities.'],
        'achievements' => ['Achievements', 'achievements', 'Highlighted achievements first.'],
        'news_notices' => ['News and notices', null, 'Latest articles and current notices.'],
        'events' => ['Upcoming events', 'events', 'The next three events.'],
        'gallery' => ['Gallery', 'gallery', 'Recent photos from published albums.'],
        'testimonials' => ['Testimonials', 'testimonials', 'Published testimonials.'],
        'admission_cta' => ['Admissions call to action', 'admissions', 'A banner inviting admission inquiries.'],
        'contact' => ['Contact and map', null, 'Address, phone, email and the map from Website settings.'],
    ];

    public function __construct(private ContentService $content) {}

    public function index(): View
    {
        $this->authorize('viewAny', HomepageSection::class);

        $sections = HomepageSection::query()->get()->keyBy('key');

        return view('admin.homepage.index', [
            'sections' => $sections,
            'reasons' => $sections->get('why_choose')?->data['items'] ?? [],
            'slides' => HeroSlide::query()->orderBy('sort_order')->orderBy('id')->get(),
            'statistics' => Statistic::query()->orderBy('sort_order')->orderBy('id')->get(),
            'icons' => HomepageRequest::ICONS,
        ]);
    }

    public function update(HomepageRequest $request): RedirectResponse
    {
        $this->authorize('update', new HomepageSection);

        DB::transaction(function () use ($request) {
            foreach ($request->sections() as $key => $values) {
                $section = HomepageSection::firstOrNew(['key' => $key]);
                $data = [
                    'is_active' => (bool) ($values['is_active'] ?? false),
                    'title' => $values['title'] ?? null,
                    'subtitle' => $values['subtitle'] ?? null,
                ];
                if ($key === 'welcome') {
                    $data['content'] = $values['content'] ?? null;
                }
                $data['translations'] = $section->setTranslations(['ne' => [
                    'title' => $values['ne_title'] ?? null,
                    'subtitle' => $values['ne_subtitle'] ?? null,
                    'content' => $key === 'welcome' ? ($values['ne_content'] ?? null) : null,
                ]])->translations;
                if ($key === 'why_choose') {
                    $data['data'] = ['items' => array_values(array_map(
                        fn ($r) => ['icon' => $r['icon'], 'title' => $r['title'], 'text' => $r['text']],
                        $request->validated('reasons') ?? [],
                    ))];
                }
                $this->content->save($section, $data);
            }
        });

        return redirect()->route('admin.homepage.index')->with('success', 'Homepage saved.');
    }
}
