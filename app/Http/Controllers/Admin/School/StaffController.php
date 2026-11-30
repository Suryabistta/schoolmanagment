<?php

namespace App\Http\Controllers\Admin\School;

use App\Enums\Role;
use App\Enums\StaffStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\School\StaffRequest;
use App\Models\StaffMember;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Rules\NepalPhone;
use App\Services\AccountInvitations;
use App\Services\AuditLogger;
use App\Services\Push\PushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private AuditLogger $audit, private AccountInvitations $invitations) {}

    public function index(Request $request): View
    {
        $search = mb_substr((string) $request->query('q'), 0, 100);
        $status = StaffStatus::tryFrom((string) $request->query('status'));
        $like = '%'.addcslashes($search, '%_\\').'%';

        return view('admin.school.staff.index', [
            'staff' => StaffMember::query()
                ->with(['user:id,name,role', 'classSections.schoolClass'])
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('designation', 'like', $like)->orWhere('department', 'like', $like)
                    ->when(NepalPhone::normalize($search), fn ($q, string $phone) => $q->orWhere('phone', $phone))))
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
        [$staff, $login] = DB::transaction(function () use ($request) {
            $staff = StaffMember::create($request->staffData());
            $this->audit->log('staff.created', $staff, ['name' => $staff->name]);

            return [$staff, $this->giveLogin($request, $staff)];
        });

        return redirect()->route('admin.staff.index')->with('success', trim(__(':name added.', ['name' => $staff->name]).' '.$login));
    }

    public function edit(StaffMember $staffMember): View
    {
        return $this->form($staffMember);
    }

    public function update(StaffRequest $request, StaffMember $staffMember): RedirectResponse
    {
        $login = DB::transaction(function () use ($request, $staffMember) {
            $staffMember->update($request->staffData());
            $this->audit->log('staff.updated', $staffMember, array_values(array_diff(array_keys($staffMember->getChanges()), ['updated_at'])));
            // Someone who left stops getting parents' messages on a phone that kept their topic.
            if ($staffMember->wasChanged('status') && $staffMember->status === StaffStatus::Left) {
                PushService::rotateUserTopics([$staffMember->user_id]);
            }

            return $this->giveLogin($request, $staffMember);
        });

        return redirect()->route('admin.staff.index')->with('success', trim(__('Staff record saved.').' '.$login));
    }

    public function destroy(StaffMember $staffMember): RedirectResponse
    {
        $staffMember->delete(); // class-teacher links are cleared by the foreign key (nullOnDelete)
        $this->audit->log('staff.deleted', $staffMember, ['name' => $staffMember->name]);
        PushService::rotateUserTopics([$staffMember->user_id]);

        return redirect()->route('admin.staff.index')->with('success', 'Staff record deleted.');
    }

    /** "Give this staff member a login": creates the account and links it. Returns the message for the admin. */
    private function giveLogin(StaffRequest $request, StaffMember $staff): ?string
    {
        if (! $request->wantsNewLogin()) {
            return null;
        }

        $temporary = $request->temporaryPassword();
        [$user, $channels] = $this->invitations->createAccount($request->loginData(), $temporary);
        $staff->update(['user_id' => $user->id]);

        return $temporary !== null
            ? __('A sign-in account was made. Give them the temporary password; they choose their own when they first sign in.')
            : __('A sign-in account was made.').' '.AccountInvitations::describe($channels);
    }

    private function form(StaffMember $staff): View
    {
        $linked = StaffMember::whereNotNull('user_id')->when($staff->exists, fn ($q) => $q->whereKeyNot($staff->id))->pluck('user_id');

        return view('admin.school.staff.form', [
            'staff' => $staff->loadMissing('user:id,name,email,phone,role'),
            'roles' => collect(Role::schoolRoles())->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all(),
            'canSendSms' => $this->invitations->canSendSms(),
            'users' => User::whereNotIn('id', $linked)->orderBy('name')->get(['id', 'name', 'email', 'role'])
                ->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->role->label()})"])->all(),
            'profiles' => module_enabled('team') ? TeacherProfile::orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }
}
