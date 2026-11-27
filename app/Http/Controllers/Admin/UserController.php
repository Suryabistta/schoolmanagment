<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Staff accounts of the current school (the user scope keeps other schools' users out).
 * Accounts are deactivated rather than deleted so the activity log keeps its history.
 */
class UserController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.users.index', ['users' => User::orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => Role::Editor, 'is_active' => true])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create([...$request->safe()->only(['name', 'email', 'role', 'password']), 'is_active' => true]);
        $this->audit->log('user.created', $user, ['email' => $user->email, 'role' => $user->role->value]);

        return redirect()->route('admin.users.index')->with('success', "Account created for {$user->name}. Share the password securely.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'role']);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $this->guardLastAdmin($user, Role::from($data['role']), $data['is_active']);

        $user->update($data);
        // A new password or a switched-off account ends old sign-ins (so switching back on revives none).
        if ($user->wasChanged(['password', 'is_active'])) {
            $user->signOutEverywhere($user->is($request->user()) ? $request->session()->getId() : null);
        }
        $this->audit->log('user.updated', $user, array_keys($user->getChanges()));

        return redirect()->route('admin.users.index')->with('success', 'Account updated.');
    }

    public function sendReset(User $user): RedirectResponse
    {
        Password::sendResetLink(['email' => $user->email]);
        $this->audit->log('user.reset_link_sent', $user);

        return back()->with('success', "A password reset link was sent to {$user->email}.");
    }

    /** A school must always keep at least one active school admin; you also can't lock yourself out. */
    private function guardLastAdmin(User $user, Role $newRole, bool $active): void
    {
        $losesAdmin = $user->isSchoolAdmin() && ($newRole !== Role::SchoolAdmin || ! $active);

        if ($losesAdmin && $user->is(auth()->user())) {
            throw ValidationException::withMessages(['role' => 'You cannot remove your own admin access or deactivate yourself.']);
        }

        if ($losesAdmin && User::where('role', Role::SchoolAdmin)->where('is_active', true)->whereKeyNot($user->id)->doesntExist()) {
            throw ValidationException::withMessages(['role' => 'The school needs at least one active school admin.']);
        }
    }
}
