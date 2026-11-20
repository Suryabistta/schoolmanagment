<?php

use App\Models\StaffMember;
use App\Models\User;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;

beforeEach(fn () => $this->actingAs(schoolAdmin()));

it('creates, lists, edits and deletes staff', function () {
    $user = teacher(['name' => 'Linked Teacher']);
    $this->get('/admin/staff/create')->assertOk()->assertSee('Linked Teacher (Teacher)');

    $this->post('/admin/staff', [
        'name' => 'Sample Staff', 'designation' => 'Science teacher', 'department' => 'Science',
        'phone' => '+977 980-0000003', 'email' => 'staff@example.com', 'joined_on_bs' => '2080-01-01',
        'status' => 'active', 'user_id' => $user->id,
    ])->assertRedirect('/admin/staff')->assertSessionHasNoErrors();

    $staff = StaffMember::firstWhere('name', 'Sample Staff');
    expect($staff->phone)->toBe('9800000003')
        ->and($staff->joined_on->toDateString())->toBe('2023-04-14')
        ->and($staff->user_id)->toBe($user->id);

    $this->get('/admin/staff')->assertOk()->assertSee('Sample Staff')->assertSee('Science teacher');
    $this->get('/admin/staff?q=nobody')->assertDontSee('Sample Staff');
    $this->get('/admin/staff?status=left')->assertDontSee('Sample Staff');

    $this->get("/admin/staff/{$staff->id}/edit")->assertOk();
    $this->put("/admin/staff/{$staff->id}", ['name' => 'Sample Staff', 'status' => 'on_leave', 'user_id' => ''])->assertSessionHasNoErrors();
    expect($staff->fresh()->status->value)->toBe('on_leave')->and($staff->fresh()->user_id)->toBeNull();

    $this->delete("/admin/staff/{$staff->id}")->assertRedirect('/admin/staff');
    expect(StaffMember::count())->toBe(0);
});

it('validates staff, including phone numbers and cross-school accounts', function () {
    $foreignUser = app(CurrentSchool::class)->run($this->makeSchool('other'), fn () => User::factory()->create(['role' => 'teacher']));
    $taken = teacher();
    StaffMember::create(['name' => 'First', 'user_id' => $taken->id, 'status' => 'active']);

    $this->post('/admin/staff', ['name' => '', 'phone' => '12', 'status' => 'retired', 'user_id' => $foreignUser->id])
        ->assertSessionHasErrors(['name', 'phone', 'status', 'user_id']);
    $this->post('/admin/staff', ['name' => 'Second', 'status' => 'active', 'user_id' => $taken->id])->assertSessionHasErrors('user_id');
});

it('is for school admins only and follows the staff module', function () {
    $staff = StaffMember::create(['name' => 'Sample Staff', 'status' => 'active']);

    foreach ([teacher(), accountant(), editor()] as $user) {
        $this->actingAs($user)->get('/admin/staff')->assertForbidden();
        $this->delete("/admin/staff/{$staff->id}")->assertForbidden();
    }

    $this->actingAs(schoolAdmin());
    app(ModuleManager::class)->override($this->school, 'staff', false);
    $this->get('/admin/staff')->assertNotFound();
});

it('does not show another school\'s staff', function () {
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('other'), fn () => StaffMember::create(['name' => 'Foreign Staff', 'status' => 'active']));

    $this->get('/admin/staff')->assertDontSee('Foreign Staff');
    $this->get("/admin/staff/{$foreign->id}/edit")->assertNotFound();
});
