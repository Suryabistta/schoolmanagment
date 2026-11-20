<?php

namespace App\Http\Controllers\Site;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Models\AcademicProgram;
use App\Models\Faq;
use App\Models\Page;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function __invoke(): View
    {
        return view('site.admissions', [
            'pages' => Page::published()->ofType(PageType::Admission)->get(),
            'faqs' => Faq::active('admission')->get(),
            'programs' => AcademicProgram::published()->ordered()->get(['id', 'name', 'grade_range']),
        ]);
    }
}
