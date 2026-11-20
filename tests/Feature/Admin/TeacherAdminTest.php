<?php

use App\Enums\TeamGroup;
use App\Models\TeacherProfile;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

it('creates a profile with a photo and shows it on Our Team', function () {
    Storage::fake('public');

    $this->post('/admin/teachers', [
        'name' => 'Anita Gurung', 'designation' => 'Head of Science', 'group' => 'teaching',
        'qualification' => 'M.Sc.', 'experience' => '12 years', 'is_active' => 1,
        'photo' => UploadedFile::fake()->image('a.jpg', 600, 800),
    ])->assertSessionHasNoErrors();

    $teacher = TeacherProfile::firstWhere('name', 'Anita Gurung');
    Storage::disk('public')->assertExists($teacher->photo);
    $this->get('/our-team')->assertSee('Anita Gurung')->assertSee('Head of Science');
});

it('validates input and rejects non-images', function () {
    $this->post('/admin/teachers', [
        'name' => '', 'designation' => '', 'group' => 'janitors',
        'photo' => UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1; ?>'),
    ])->assertSessionHasErrors(['name', 'designation', 'group', 'photo']);
});

it('filters by group and search', function () {
    TeacherProfile::create(['name' => 'Sita Sharma', 'designation' => 'Principal', 'group' => TeamGroup::Leadership]);
    TeacherProfile::create(['name' => 'Bikash Thapa', 'designation' => 'English teacher', 'group' => TeamGroup::Teaching]);

    $this->get('/admin/teachers?group=leadership')->assertSee('Sita Sharma')->assertDontSee('Bikash Thapa');
    $this->get('/admin/teachers?q=english')->assertSee('Bikash Thapa')->assertDontSee('Sita Sharma');
});

it('hides and shows a profile', function () {
    $t = TeacherProfile::create(['name' => 'Ramesh Adhikari', 'designation' => 'Teacher']);

    $this->patch("/admin/teachers/{$t->id}/active", ['is_active' => 0]);
    expect($t->fresh()->is_active)->toBeFalse();
    $this->get('/our-team')->assertDontSee('Ramesh Adhikari');

    $this->patch("/admin/teachers/{$t->id}/active", ['is_active' => 1]);
    $this->get('/our-team')->assertSee('Ramesh Adhikari');
});

it('reorders within the same group only', function () {
    $l1 = TeacherProfile::create(['name' => 'L1', 'designation' => 'x', 'group' => TeamGroup::Leadership, 'sort_order' => 0]);
    $t1 = TeacherProfile::create(['name' => 'T1', 'designation' => 'x', 'group' => TeamGroup::Teaching, 'sort_order' => 0]);
    $t2 = TeacherProfile::create(['name' => 'T2', 'designation' => 'x', 'group' => TeamGroup::Teaching, 'sort_order' => 1]);

    $this->patch("/admin/teachers/{$t2->id}/move", ['direction' => 'up']);

    expect(TeacherProfile::where('group', 'teaching')->orderBy('sort_order')->pluck('name')->all())->toBe(['T2', 'T1'])
        ->and($l1->fresh()->sort_order)->toBe(0);
});

it('updates and deletes a profile', function () {
    $t = TeacherProfile::create(['name' => 'Old', 'designation' => 'x']);

    $this->put("/admin/teachers/{$t->id}", ['name' => 'New', 'designation' => 'Teacher', 'group' => 'administration', 'is_active' => 1])->assertSessionHasNoErrors();
    expect($t->fresh()->group)->toBe(TeamGroup::Administration);

    $this->delete("/admin/teachers/{$t->id}")->assertRedirect('/admin/teachers');
    expect(TeacherProfile::find($t->id))->toBeNull();
});

it('cannot touch another school\'s profile', function () {
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, fn () => TeacherProfile::create(['name' => 'Theirs', 'designation' => 'x']));
    app(CurrentSchool::class)->set($this->school);

    $this->get("/admin/teachers/{$theirs->id}/edit")->assertNotFound();
    $this->put("/admin/teachers/{$theirs->id}", ['name' => 'X', 'designation' => 'x', 'group' => 'teaching'])->assertNotFound();
    $this->patch("/admin/teachers/{$theirs->id}/active", ['is_active' => 0])->assertNotFound();
    $this->delete("/admin/teachers/{$theirs->id}")->assertNotFound();
});

it('is unavailable when the team module is off', function () {
    app(ModuleManager::class)->override($this->school, 'team', false);
    $this->get('/admin/teachers')->assertNotFound();
});

it('renders the list, create and edit pages', function () {
    $t = TeacherProfile::create(['name' => 'Sita', 'designation' => 'Principal', 'group' => TeamGroup::Leadership]);
    $this->get('/admin/teachers')->assertOk()->assertSee('School leadership');
    $this->get('/admin/teachers/create')->assertOk();
    $this->get("/admin/teachers/{$t->id}/edit")->assertOk()->assertSee('Edit Sita');
});
