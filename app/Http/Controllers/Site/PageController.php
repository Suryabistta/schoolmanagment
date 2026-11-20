<?php

namespace App\Http\Controllers\Site;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\View\View;

/** General standalone pages such as the privacy policy. */
class PageController extends Controller
{
    public function __invoke(Page $page): View
    {
        abort_unless($page->isPublished() && $page->type === PageType::General, 404);

        return view('site.page', ['page' => $page, 'section' => null, 'siblings' => collect()]);
    }
}
