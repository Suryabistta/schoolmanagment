<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\AdmissionInquiry;
use App\Models\AuditLog;
use App\Models\ContactInquiry;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\Page;
use App\Services\Analytics\SchoolAnalytics;
use App\Services\ModuleManager;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ModuleManager $modules): View
    {
        // label, count, link route, module (null = always)
        $cards = collect([
            ['Published pages', fn () => Page::published()->count(), 'admin.pages.index', null],
            ['News articles', fn () => NewsArticle::published()->count(), 'admin.news.index', 'news'],
            ['Active notices', fn () => Notice::published()->current()->count(), 'admin.notices.index', 'notices'],
            ['Upcoming events', fn () => Event::published()->upcoming()->count(), 'admin.events.index', 'events'],
            ['Gallery albums', fn () => GalleryAlbum::published()->count(), 'admin.gallery.index', 'gallery'],
        ])
            ->filter(fn ($c) => $c[3] === null || $modules->enabled($c[3]))
            ->map(fn ($c) => ['label' => $c[0], 'count' => $c[1](), 'url' => Route::has($c[2]) ? route($c[2]) : null]);

        $quick = collect([
            ['Write a news article', 'admin.news.create', 'news', 'newspaper'],
            ['Post a notice', 'admin.notices.create', 'notices', 'megaphone'],
            ['Add an event', 'admin.events.create', 'events', 'calendar-days'],
            ['Create a photo album', 'admin.gallery.create', 'gallery', 'photo'],
        ])->filter(fn ($q) => $modules->enabled($q[2]) && Route::has($q[1]));

        $inquiries = collect([
            ['New admission inquiries', $modules->enabled('admissions') ? AdmissionInquiry::class : null, 'admin.admission-inquiries.index'],
            ['New contact messages', ContactInquiry::class, 'admin.contact-inquiries.index'],
        ])->filter(fn ($i) => $i[1])->map(fn ($i) => [
            'label' => $i[0],
            'count' => $i[1]::where('status', InquiryStatus::New)->count(),
            'url' => route($i[2]),
            'recent' => $i[1]::latest('id')->limit(5)->get(),
            'route' => $i[2],
        ]);

        return view('admin.dashboard', [
            'kpis' => auth()->user()->can('view-analytics') ? app(SchoolAnalytics::class)->kpis() : [],
            'inquiries' => $inquiries,
            'cards' => $cards,
            'quick' => $quick,
            'drafts' => $modules->enabled('news') ? NewsArticle::where('status', 'draft')->latest('updated_at')->limit(5)->get(['id', 'title', 'slug', 'updated_at']) : collect(),
            'activity' => auth()->user()->can('view-audit-log')
                ? AuditLog::where('school_id', current_school()->id)->with('user:id,name')->latest('id')->limit(8)->get()
                : collect(),
        ]);
    }
}
