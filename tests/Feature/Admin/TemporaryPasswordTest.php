<?php

use App\Models\Plan;
use App\Models\User;
use App\Tenancy\UserScope;
use Illuminate\Support\Facades\Hash;

it('makes an account created with a temporary password choose its own first', function () {
    $this->actingAs(schoolAdmin())->post('/admin/users', ['name' => 'New Teacher', 'email' => 'new@example.com', 'role' => 'teacher', 'password_setup' => 'temporary', 'password' => 'TempPass1234'])
        ->assertSessionHas('success', 'Account created for New Teacher. Give them the temporary password; they choose their own when they first sign in.');
    $user = User::firstWhere('email', 'new@example.com');
    auth()->logout();

    $this->post('/admin/login', ['email' => 'new@example.com', 'password' => 'TempPass1234'])->assertRedirect('/admin');

    expect($user->fresh()->must_change_password)->toBeTrue();
    $this->get('/admin')->assertRedirect('/admin/password/change');
    $this->get('/admin/students')->assertRedirect('/admin/password/change');
    $this->get('/admin/password/change')->assertOk()->assertSee('Choose your own password');
});

it('lets them in once they have picked a new password', function () {
    $user = teacher();
    $user->forceFill(['must_change_password' => true])->save();

    $this->actingAs($user)->put('/admin/password/change', ['password' => 'MyOwnPass123', 'password_confirmation' => 'MyOwnPass123'])
        ->assertRedirect('/admin');

    expect($user->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check('MyOwnPass123', $user->fresh()->password))->toBeTrue();
    $this->get('/admin')->assertOk();
});

it('does not accept the temporary password as the new one', function () {
    $user = teacher(['password' => 'TempPass1234']);
    $user->forceFill(['must_change_password' => true])->save();

    $this->actingAs($user)->put('/admin/password/change', ['password' => 'TempPass1234', 'password_confirmation' => 'TempPass1234'])
        ->assertSessionHasErrors(['password' => 'Choose a new password, not the temporary one.']);

    expect($user->fresh()->must_change_password)->toBeTrue();
});

it('still lets them sign out', function () {
    $user = teacher();
    $user->forceFill(['must_change_password' => true])->save();

    $this->actingAs($user)->post('/admin/logout')->assertRedirect('/admin/login');

    $this->assertGuest();
});

it('treats a password an admin sets for someone else as temporary', function () {
    $teacher = teacher();

    $this->actingAs(schoolAdmin())->put("/admin/users/{$teacher->id}", ['name' => $teacher->name, 'email' => $teacher->email, 'role' => 'teacher', 'is_active' => 1, 'password' => 'Reset123456'])
        ->assertRedirect('/admin/users');

    expect($teacher->fresh()->must_change_password)->toBeTrue();
});

it('makes the first admin of a school made in the console choose their own password', function () {
    $plan = Plan::create(['key' => 'basic', 'name' => 'Basic', 'modules' => []]);
    $this->actAsConsole();

    $this->actingAs(platformOwner())->post(route('console.schools.store'), [
        'name' => 'Himal School', 'subdomain' => 'himal', 'plan_id' => $plan->id, 'status' => 'active',
        'admin_name' => 'Head Teacher', 'admin_email' => 'head@himal.example', 'admin_password' => 'StrongPass123',
    ])->assertRedirect();

    expect(User::withoutGlobalScope(UserScope::class)->firstWhere('email', 'head@himal.example')->must_change_password)->toBeTrue();
});
