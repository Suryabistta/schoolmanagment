<?php

namespace App\Http\Controllers\Site;

use App\Enums\PageType;
use App\Enums\TeamGroup;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\TeacherProfile;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(): View
    {
        $pages = Page::published()->ofType(PageType::About)->get();

        return view('site.about.index', [
            'pages' => $pages,
            'introduction' => $pages->firstWhere('slug', Page::INTRODUCTION),
            'principal' => $pages->firstWhere('slug', Page::PRINCIPAL_MESSAGE),
            'leaders' => ! module_enabled('team') ? collect() : TeacherProfile::active()->where('group', TeamGroup::Leadership)->limit(6)->get(),
            'policies' => Page::published()->ofType(PageType::Policy)->get(['id', 'title', 'slug', 'excerpt']),
        ]);
    }

    public function show(Page $page): View
    {
        abort_unless($page->isPublished() && in_array($page->type, [PageType::About, PageType::Policy], true), 404);

        return view('site.page', [
            'page' => $page,
            'section' => ['label' => 'About Us', 'route' => 'about'],
            'siblings' => Page::published()->ofType($page->type)->get(['id', 'title', 'slug', 'type']),
        ]);
    }
}
