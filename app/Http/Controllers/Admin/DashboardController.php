<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Enums\Role;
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
use App\Services\Dashboard\OnboardingChecklist;
use App\Services\Dashboard\RoleDashboard;
use App\Services\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Role-aware home page. School admins: getting-started checklist, key school numbers, what is waiting
 * today, then the website. Teachers: their registers, marks, periods and leave. Accountants: today's
 * counter and dues. Content editors: the website. Each block needs its module and the user's permission.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ModuleManager $modules, OnboardingChecklist $checklist, RoleDashboard $panels): View
    {
        $user = $request->user();
        $isAdmin = $user->can('manage-settings');
        $steps = $isAdmin && ! $checklist->isDismissed() ? $checklist->steps() : [];

        return view('admin.dashboard', [
            'checklist' => $steps,
            'checklistDone' => $steps !== [] && collect($steps)->every('done'),
            'kpis' => $user->can('view-analytics') ? app(SchoolAnalytics::class)->kpis() : [],
            'attention' => $isAdmin ? $panels->adminAttention($user) : [],
            'teacher' => $user->hasRole(Role::Teacher) ? $panels->teacher($user) : null,
            'accountant' => $user->hasRole(Role::Accountant) ? $panels->accountant($user) : null,
            ...($user->can('manage-content') ? $this->website($modules) : ['cards' => collect(), 'quick' => collect(), 'inquiries' => collect(), 'drafts' => collect()]),
            'activity' => $user->can('view-audit-log')
                ? AuditLog::where('school_id', current_school()->id)->with('user:id,name')->latest('id')->limit(8)->get()
                : collect(),
        ]);
    }

    /** Hides the getting-started list once every step is done (for the whole school). */
    public function dismissChecklist(OnboardingChecklist $checklist): RedirectResponse
    {
        abort_unless(collect($checklist->steps())->every('done'), 422, __('Finish every step first.'));
        $checklist->dismiss();

        return redirect()->route('admin.dashboard')->with('success', __('Getting started list hidden.'));
    }

    /** Website numbers, shortcuts, new inquiries and drafts: for those who edit the website. */
    private function website(ModuleManager $modules): array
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
            ->map(fn ($c) => ['label' => __($c[0]), 'count' => $c[1](), 'url' => Route::has($c[2]) ? route($c[2]) : null]);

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
            'label' => __($i[0]),
            'count' => $i[1]::where('status', InquiryStatus::New)->count(),
            'url' => route($i[2]),
            'recent' => $i[1]::latest('id')->limit(5)->get(),
            'route' => $i[2],
        ]);

        return [
            'cards' => $cards,
            'quick' => $quick,
            'inquiries' => $inquiries,
            'drafts' => $modules->enabled('news') ? NewsArticle::where('status', 'draft')->latest('updated_at')->limit(5)->get(['id', 'title', 'slug', 'updated_at']) : collect(),
        ];
    }
}
