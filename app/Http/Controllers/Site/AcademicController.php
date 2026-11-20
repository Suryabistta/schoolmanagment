<?php

namespace App\Http\Controllers\Site;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Models\AcademicProgram;
use App\Models\Page;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function index(): View
    {
        return view('site.academics.index', [
            'programs' => AcademicProgram::published()->ordered()->get(),
            'pages' => Page::published()->ofType(PageType::Academic)->get(),
        ]);
    }

    public function program(AcademicProgram $program): View
    {
        abort_unless($program->isPublished(), 404);

        return view('site.academics.program', [
            'program' => $program,
            'others' => AcademicProgram::published()->ordered()->whereKeyNot($program->id)->get(['id', 'name', 'slug', 'grade_range']),
        ]);
    }

    public function page(Page $page): View
    {
        abort_unless($page->isPublished() && $page->type === PageType::Academic, 404);

        return view('site.page', [
            'page' => $page,
            'section' => ['label' => 'Academics', 'route' => 'academics.index'],
            'siblings' => Page::published()->ofType(PageType::Academic)->get(['id', 'title', 'slug', 'type']),
        ]);
    }
}
