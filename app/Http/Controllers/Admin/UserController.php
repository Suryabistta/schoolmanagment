<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Mail\SignInEmailChanged;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Services\AccountInvitations;
use App\Services\AuditLogger;
use App\Services\Push\PushService;
use App\Services\Sms\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Staff accounts of the current school (the user scope keeps other schools' users out).
 * Accounts are deactivated rather than deleted so the activity log keeps its history.
 * New accounts get a "set your password" link (AccountInvitations) or a temporary password
 * that must be changed at first sign-in.
 */
class UserController extends Controller
{
    public function __construct(private AuditLogger $audit, private AccountInvitations $invitations) {}

    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q')), 0, 100);
        $role = Role::tryFrom((string) $request->query('role'));
        $status = in_array($request->query('status'), ['active', 'deactivated', 'invited'], true) ? $request->query('status') : null;
        $like = '%'.addcslashes($search, '%_\\').'%';
        $phone = SmsService::mobileNumber($search);

        return view('admin.users.index', [
            'users' => User::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)
                    ->when($phone, fn ($q) => $q->orWhere('phone', $phone))))
                ->when($role, fn ($q) => $q->where('role', $role))
                ->when($status === 'active', fn ($q) => $q->where('is_active', true))
                ->when($status === 'deactivated', fn ($q) => $q->where('is_active', false))
                ->when($status === 'invited', fn ($q) => $q->where('is_active', true)->whereNull('last_login_at'))
                ->orderByDesc('is_active')->orderBy('name')
                ->paginate(50)->withQueryString(),
            'search' => $search,
            'roles' => collect(Role::schoolRoles())->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['role' => Role::Editor, 'is_active' => true]),
            'canSendSms' => $this->invitations->canSendSms(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        [$user, $channels] = $this->invitations->createAccount(
            $request->safe()->only(['name', 'email', 'phone', 'role']),
            $request->wantsInvitation() ? null : $request->validated('password'),
        );

        $message = $request->wantsInvitation()
            ? __('Account created for :name.', ['name' => $user->name]).' '.AccountInvitations::describe($channels)
            : __('Account created for :name. Give them the temporary password; they choose their own when they first sign in.', ['name' => $user->name]);

        return redirect()->route('admin.users.index')->with('success', $message);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'canSendSms' => $this->invitations->canSendSms()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'phone', 'role']);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $this->guardLastAdmin($user, Role::from($data['role']), $data['is_active']);

        $previousEmail = $user->email;
        $user->fill($data);
        // A password typed by an admin for someone else is temporary: they choose their own at next sign-in.
        if ($request->filled('password')) {
            $user->must_change_password = ! $user->is($request->user());
        }
        $user->save();
        // A new password or a switched-off account ends old sign-ins (so switching back on revives none).
        if ($user->wasChanged(['password', 'is_active'])) {
            $user->signOutEverywhere($user->is($request->user()) ? $request->session()->getId() : null);
        }
        // A phone that kept the old name of their message topic stops getting their parents' messages.
        if ($user->wasChanged('role') || ($user->wasChanged('is_active') && ! $user->is_active)) {
            PushService::rotateUserTopics([$user->id]);
        }
        $this->audit->log('user.updated', $user, array_keys($user->getChanges()));

        // As under My account: the old address hears that sign-in and reset emails now go elsewhere.
        if ($user->wasChanged('email') && $previousEmail !== null) {
            Mail::to($previousEmail)->locale($user->preferredLocale())->queue(new SignInEmailChanged(
                (string) setting('school_name', current_school()?->name), $user->name, changedByAdmin: ! $user->is($request->user()),
            ));
        }

        return redirect()->route('admin.users.index')->with('success', __('Account updated.'));
    }

    /** A new "set your password" link by email and/or SMS (also how a phone-only account resets its password). */
    public function invite(User $user): RedirectResponse
    {
        abort_unless($user->is_active, 404);
        $channels = $this->invitations->send($user);

        return back()->with($channels ? 'success' : 'error', AccountInvitations::describe($channels)
            ?? __('Nothing was sent: this account has no email, and SMS is not set up for the school.'));
    }

    public function sendReset(User $user): RedirectResponse
    {
        abort_unless($user->email, 404);
        // Queued, with the link made here on the school's host (ResetPasswordLink).
        Password::sendResetLink(['email' => $user->email], fn (User $account, string $token) => $account->notify(new ResetPasswordLink($token, $account)));
        $this->audit->log('user.reset_link_sent', $user);

        return back()->with('success', __('A password reset link was sent to :email.', ['email' => $user->email]));
    }

    /** A school must always keep at least one active school admin; you also can't lock yourself out. */
    private function guardLastAdmin(User $user, Role $newRole, bool $active): void
    {
        $losesAdmin = $user->isSchoolAdmin() && ($newRole !== Role::SchoolAdmin || ! $active);

        if ($losesAdmin && $user->is(auth()->user())) {
            throw ValidationException::withMessages(['role' => __('You cannot remove your own admin access or deactivate yourself.')]);
        }

        if ($losesAdmin && User::where('role', Role::SchoolAdmin)->where('is_active', true)->whereKeyNot($user->id)->doesntExist()) {
            throw ValidationException::withMessages(['role' => __('The school needs at least one active school admin.')]);
        }
    }
}
