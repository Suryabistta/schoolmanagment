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
use App\Services\Dashboard\OnboardingChecklist;
use App\Services\Dashboard\RoleDashboard;
use App\Services\Dashboard\SchoolOverview;
use App\Services\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Role-aware home page, one layout per role in the same visual language:
 *  - school admins: greeting, four headline figures with trends, attendance and fee charts, what needs
 *    attention, quick actions, the setup checklist (until it is complete), a small website card, recent activity;
 *  - teachers: today's classes, registers, marks, homework falling due;
 *  - accountants: today's counter by method, the month, approvals and the largest dues;
 *  - content editors: the website.
 * Each block needs its module and the user's permission.
 */
class DashboardController extends Controller
{
    /** Audit entries left out of "Recent activity": sign-ins and record views say nothing about the school's day. */
    private const QUIET_ACTIONS = ['login', 'logout'];

    public function __invoke(Request $request, ModuleManager $modules, OnboardingChecklist $checklist, RoleDashboard $panels, SchoolOverview $overview): View
    {
        $user = $request->user();
        $isAdmin = $user->can('manage-settings');
        $steps = $isAdmin && ! $checklist->isDismissed() ? $checklist->steps() : [];
        $managesFees = $user->can('manage-fees');

        return view('admin.dashboard', [
            'role' => match (true) {
                $isAdmin => 'admin',
                $user->hasRole(Role::Teacher) => 'teacher',
                $user->hasRole(Role::Accountant) => 'accountant',
                default => 'editor',
            },
            // The checklist goes away by itself once every step is done (or the school hid it).
            'checklist' => collect($steps)->every('done') ? [] : $steps,
            'figures' => $isAdmin ? [
                'students' => $overview->students(),
                'attendance' => $overview->attendance(),
                'fees' => $managesFees ? $overview->fees() : null,
                'dues' => $managesFees ? $overview->dues() : null,
            ] : null,
            'attendanceTrend' => $isAdmin ? $overview->attendanceTrend() : null,
            'feeTrend' => $managesFees && ($isAdmin || $user->hasRole(Role::Accountant)) ? $overview->feeTrend() : null,
            'attention' => $panels->needsAttention($user),
            'actions' => $panels->quickActions($user),
            'teacher' => $user->hasRole(Role::Teacher) ? $panels->teacher($user) : null,
            'accountant' => $user->hasRole(Role::Accountant) ? $panels->accountant($user) : null,
            'website' => $user->can('manage-content') ? $this->website($modules, withLists: ! $isAdmin) : null,
            'activity' => $user->can('view-audit-log')
                ? AuditLog::where('school_id', current_school()->id)->whereNotIn('action', self::QUIET_ACTIONS)->where('action', 'not like', '%.viewed')->with('user:id,name')->latest('id')->limit(5)->get()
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

    /**
     * Website numbers for those who edit the website; content editors (whose whole dashboard it is) also get
     * the newest inquiries and their unfinished drafts.
     *
     * @return array{cards: Collection, inquiries: Collection, drafts: Collection}
     */
    private function website(ModuleManager $modules, bool $withLists): array
    {
        // label, count, link route, module (null = always), icon
        $cards = collect([
            ['Published pages', fn () => Page::published()->count(), 'admin.pages.index', null, 'document-text'],
            ['News articles', fn () => NewsArticle::published()->count(), 'admin.news.index', 'news', 'newspaper'],
            ['Active notices', fn () => Notice::published()->current()->count(), 'admin.notices.index', 'notices', 'megaphone'],
            ['Upcoming events', fn () => Event::published()->upcoming()->count(), 'admin.events.index', 'events', 'calendar-days'],
            ['Gallery albums', fn () => GalleryAlbum::published()->count(), 'admin.gallery.index', 'gallery', 'photo'],
        ])
            ->filter(fn ($c) => $c[3] === null || $modules->enabled($c[3]))
            ->map(fn ($c) => ['label' => __($c[0]), 'count' => $c[1](), 'url' => Route::has($c[2]) ? route($c[2]) : null, 'icon' => $c[4]])
            ->values();

        $inquiries = ! $withLists ? collect() : collect([
            ['New admission inquiries', $modules->enabled('admissions') ? AdmissionInquiry::class : null, 'admin.admission-inquiries.index'],
            ['New contact messages', ContactInquiry::class, 'admin.contact-inquiries.index'],
        ])->filter(fn ($i) => $i[1])->map(fn ($i) => [
            'label' => __($i[0]),
            'count' => $i[1]::where('status', InquiryStatus::New)->count(),
            'url' => route($i[2]),
            'recent' => $i[1]::latest('id')->limit(5)->get(),
            'route' => $i[2],
        ])->values();

        return [
            'cards' => $cards,
            'inquiries' => $inquiries,
            'drafts' => $withLists && $modules->enabled('news') ? NewsArticle::where('status', 'draft')->latest('updated_at')->limit(5)->get(['id', 'title', 'slug', 'updated_at']) : collect(),
        ];
    }
}
