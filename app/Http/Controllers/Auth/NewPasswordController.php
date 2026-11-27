<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * First sign-in with a temporary password: the person picks their own before using the admin panel
 * (App\Http\Middleware\RequireOwnPassword sends them here).
 */
class NewPasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.change-password', ['area' => 'admin']);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults(), function (string $attribute, mixed $value, Closure $fail) use ($request) {
                if (Hash::check((string) $value, $request->user()->getAuthPassword())) {
                    $fail(__('Choose a new password, not the temporary one.'));
                }
            }],
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();
        // Whoever else knows the temporary password is signed out everywhere else.
        $user->signOutEverywhere($request->session()->getId());
        $audit->log('profile.password_changed', $user);

        return redirect()->route('admin.dashboard')->with('success', __('Your password is set. Welcome!'));
    }
}
