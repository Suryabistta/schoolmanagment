<?php

namespace App\Http\Controllers\Admin\School;

use App\Enums\StaffStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\School\StaffRequest;
use App\Models\StaffMember;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $search = mb_substr((string) $request->query('q'), 0, 100);
        $status = StaffStatus::tryFrom((string) $request->query('status'));
        $like = '%'.addcslashes($search, '%_\\').'%';

        return view('admin.school.staff.index', [
            'staff' => StaffMember::query()
                ->with(['user:id,name,role', 'classSections.schoolClass'])
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('designation', 'like', $like)->orWhere('department', 'like', $like)))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("status = 'left'")->orderBy('name')
                ->paginate(30)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return $this->form(new StaffMember(['status' => StaffStatus::Active]));
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $staff = StaffMember::create($request->staffData());
        $this->audit->log('staff.created', $staff, ['name' => $staff->name]);

        return redirect()->route('admin.staff.index')->with('success', "{$staff->name} added.");
    }

    public function edit(StaffMember $staffMember): View
    {
        return $this->form($staffMember);
    }

    public function update(StaffRequest $request, StaffMember $staffMember): RedirectResponse
    {
        $staffMember->update($request->staffData());
        $this->audit->log('staff.updated', $staffMember, array_values(array_diff(array_keys($staffMember->getChanges()), ['updated_at'])));

        return redirect()->route('admin.staff.index')->with('success', 'Staff record saved.');
    }

    public function destroy(StaffMember $staffMember): RedirectResponse
    {
        $staffMember->delete(); // class-teacher links are cleared by the foreign key (nullOnDelete)
        $this->audit->log('staff.deleted', $staffMember, ['name' => $staffMember->name]);

        return redirect()->route('admin.staff.index')->with('success', 'Staff record deleted.');
    }

    private function form(StaffMember $staff): View
    {
        $linked = StaffMember::whereNotNull('user_id')->when($staff->exists, fn ($q) => $q->whereKeyNot($staff->id))->pluck('user_id');

        return view('admin.school.staff.form', [
            'staff' => $staff,
            'users' => User::whereNotIn('id', $linked)->orderBy('name')->get(['id', 'name', 'email', 'role'])
                ->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->role->label()})"])->all(),
            'profiles' => module_enabled('team') ? TeacherProfile::orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }
}
