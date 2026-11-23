<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HeroSlideRequest;
use App\Models\HeroSlide;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HeroSlideController extends Controller
{
    private const FILES = ['image' => ['folder' => 'banners', 'width' => 2400]];

    public function __construct(private ContentService $content) {}

    public function create(): View
    {
        $this->authorize('create', HeroSlide::class);

        return view('admin.homepage.slide-form', ['slide' => new HeroSlide(['is_active' => true])]);
    }

    public function store(HeroSlideRequest $request): RedirectResponse
    {
        $this->authorize('create', HeroSlide::class);

        $this->content->save(new HeroSlide, [
            ...$this->data($request),
            'sort_order' => (int) HeroSlide::max('sort_order') + 1,
        ], self::FILES);

        return redirect()->route('admin.homepage.index')->with('success', 'Banner slide added.');
    }

    public function edit(HeroSlide $slide): View
    {
        $this->authorize('update', $slide);

        return view('admin.homepage.slide-form', ['slide' => $slide]);
    }

    public function update(HeroSlideRequest $request, HeroSlide $slide): RedirectResponse
    {
        $this->authorize('update', $slide);
        $this->content->save($slide, $this->data($request), self::FILES, $request->boolean('remove_image') ? ['image'] : []);

        return redirect()->route('admin.homepage.index')->with('success', 'Banner slide saved.');
    }

    public function move(Request $request, HeroSlide $slide): RedirectResponse
    {
        $this->authorize('update', $slide);
        $this->content->move($slide, $request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    public function destroy(HeroSlide $slide): RedirectResponse
    {
        $this->authorize('delete', $slide);
        $this->content->delete($slide, ['image']);

        return redirect()->route('admin.homepage.index')->with('success', 'Banner slide deleted.');
    }

    private function data(HeroSlideRequest $request): array
    {
        $translations = (new HeroSlide)->setTranslations(['ne' => array_intersect_key((array) $request->validated('translations.ne'), array_flip(['heading', 'description', 'primary_label', 'secondary_label']))])->translations;

        return [...$request->safe()->except(['remove_image', 'translations']), 'translations' => $translations, 'is_active' => $request->boolean('is_active')];
    }
}
