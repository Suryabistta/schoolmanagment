<?php

namespace App\Http\Controllers\Console;

use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Console\StoreSchoolRequest;
use App\Http\Requests\Console\UpdateSchoolRequest;
use App\Models\AuditLog;
use App\Models\DataExport;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ModuleManager;
use App\Services\Platform\SchoolBilling;
use App\Services\Privacy\SchoolDataExporter;
use App\Services\SchoolProvisioner;
use App\Tenancy\HostResolver;
use App\Tenancy\UserScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function index(Request $request): View
    {
        $search = mb_substr((string) $request->query('q'), 0, 100);
        $status = SchoolStatus::tryFrom((string) $request->query('status'));

        return view('console.schools.index', [
            'schools' => School::with('plan', 'primaryDomain')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('subdomain', 'like', '%'.addcslashes($search, '%_\\').'%')))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderBy('name')
                ->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('console.schools.form', ['school' => new School(['status' => SchoolStatus::Active]), 'plans' => Plan::where('is_active', true)->get()]);
    }

    public function store(StoreSchoolRequest $request, SchoolProvisioner $provisioner, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();

        $school = $provisioner->create(
            [...collect($data)->only(['name', 'subdomain', 'plan_id', 'trial_ends_at', 'contact_email', 'contact_phone'])->all(), 'status' => SchoolStatus::from($data['status'])],
            ['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password']],
        );

        // The console typed this password: the school's admin chooses their own at first sign-in.
        User::withoutGlobalScope(UserScope::class)->where('school_id', $school->id)->where('email', $data['admin_email'])
            ->update(['must_change_password' => true]);
        $audit->log('school.created', $school, ['subdomain' => $school->subdomain, 'admin_email' => $data['admin_email']]);

        return redirect()->route('console.schools.show', $school)->with('success', __('School created. Its admin can sign in at :url.', ['url' => $school->url('admin')]));
    }

    public function show(Request $request, School $school, ModuleManager $modules, SchoolDataExporter $exporter): View
    {
        $school->load('plan', 'domains', 'moduleOverrides', 'closer:id,name');
        $exports = $school->dataExports()->with('requester:id,name')->latest('id')->limit(10)->get();

        return view('console.schools.show', [
            'school' => $school,
            'exports' => $exports,
            // Fresh short-lived links, only for the exports this platform user asked for.
            'downloadUrls' => $exports->filter(fn (DataExport $export) => $export->isReady() && $export->isRequestedBy($request->user()))
                ->mapWithKeys(fn (DataExport $export) => [$export->id => $exporter->downloadUrl($export, console: true)]),
            'invoices' => $school->invoices()->latest('issued_on')->latest('id')->get(),
            'suggestion' => app(SchoolBilling::class)->suggestion($school),
            'catalogue' => collect($modules->catalogue())->groupBy(fn ($m) => $m['group'], preserveKeys: true),
            'enabled' => $modules->resolve($school),
            'overrides' => $school->moduleOverrides->pluck('enabled', 'module_key'),
            // What platform staff did inside this school through support access.
            'supportLog' => AuditLog::where('school_id', $school->id)->whereNotNull('support_user_id')
                ->with(['supportUser:id,name', 'user' => fn ($query) => $query->withoutGlobalScope(UserScope::class)->select('id', 'name')])
                ->latest('id')->limit(25)->get(),
        ]);
    }

    public function edit(School $school): View
    {
        return view('console.schools.form', ['school' => $school, 'plans' => Plan::all()]);
    }

    public function update(UpdateSchoolRequest $request, School $school, ModuleManager $modules, AuditLogger $audit): RedirectResponse
    {
        $oldHost = $school->subdomainHost();
        $school->update($request->validated());

        HostResolver::forget($oldHost);
        HostResolver::forget($school->subdomainHost());
        $school->domains->each(fn ($d) => HostResolver::forget($d->domain));
        $modules->flush($school);
        $audit->log('school.updated', $school, $school->getChanges());

        return redirect()->route('console.schools.show', $school)->with('success', 'School updated.');
    }
}
