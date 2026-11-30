<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SignInEmailChanged;
use App\Rules\SignInEmailAvailable;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * My account. The sign-in mobile number is set by a school admin, not here. Changing the email needs
 * the current password (a session left open or taken over must not be enough to send password resets
 * to another mailbox), and the old address is told about it. The admin panel language is chosen here too;
 * flash messages stay untranslated so the flash component shows them in the newly chosen language.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $previousEmail = $user->email;
        $changesEmail = $request->input('email') !== $previousEmail;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            // Optional for someone who signs in with their mobile number.
            'email' => [$user->phone ? 'nullable' : 'required', 'email', 'max:150', new SignInEmailAvailable($user->id)],
            // Its own name: the "Change password" form on the same page has a current_password field too.
            'current_password_for_email' => [Rule::excludeIf(! $changesEmail), 'required', 'current_password'],
            // Admin panel language (App\Http\Middleware\SetUserLocale); left as it is when the form doesn't send it.
            'locale' => ['sometimes', 'nullable', Rule::in(['en', 'ne'])],
        ], [
            'current_password_for_email.required' => __('Type your current password to change your email.'),
            'current_password_for_email.current_password' => __('That is not your current password.'),
        ]);

        $user->update(Arr::only($data, ['name', 'email', 'locale']));
        $audit->log('profile.updated', $user, array_keys($user->getChanges()));

        if ($user->wasChanged('email') && $previousEmail !== null) {
            // The old address is no longer the account's, so the language is set by hand (the queue would otherwise send English).
            Mail::to($previousEmail)->locale($user->preferredLocale())
                ->queue(new SignInEmailChanged((string) setting('school_name', current_school()?->name), $user->name));
        }

        return back()->with('success', 'Your details were saved.');
    }

    public function password(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password'), 'remember_token' => Str::random(60)])->save();
        $user->signOutEverywhere($request->session()->getId());
        $audit->log('profile.password_changed', $user);

        return back()->with('success', 'Password changed. You were signed out on other devices and in the app.');
    }
}
