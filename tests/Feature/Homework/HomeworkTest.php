<?php

use App\Models\Homework;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Services\ModuleManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->teacherStaff = StaffMember::create([
        'name' => 'Gita Sharma',
        'designation' => 'Secondary Mathematics Teacher',
        'department' => 'Mathematics',
        'status' => 'active',
    ]);

    $this->subject = Subject::create([
        'school_class_id' => $this->s['g5']->id,
        'name' => 'Compulsory Mathematics',
        'code' => 'MTH-5',
        'credit_hours' => 4,
        'theory_full_marks' => 75,
        'theory_pass_marks' => 30,
        'practical_full_marks' => 25,
        'practical_pass_marks' => 10,
    ]);
});

it('blocks access when homework module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'homework', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.homework.index'))->assertNotFound();
});

it('renders homework list for school admin and teachers', function () {
    $this->actingAs(schoolAdmin());

    Homework::create([
        'school_id' => current_school()->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'staff_id' => $this->teacherStaff->id,
        'title' => 'Geometry Chapter 3 Exercise 3.1',
        'description' => 'Complete questions 1 through 10 in your notebook.',
        'assigned_on' => now()->toDateString(),
        'due_on' => now()->addDay()->toDateString(),
        'due_on_bs' => '2083-08-16',
        'status' => 'assigned',
    ]);

    $this->get(route('admin.homework.index'))
        ->assertOk()
        ->assertSee('Daily Homework & Digital Diary')
        ->assertSee('Geometry Chapter 3 Exercise 3.1')
        ->assertSee('Compulsory Mathematics')
        ->assertSee('Gita Sharma');
});

it('allows school admin or teacher to assign homework with attachment', function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->s['g5a']->update(['class_teacher_id' => $this->teacherStaff->id]); // an admin assigns as the class teacher
    $this->actingAs(schoolAdmin());

    $response = $this->post(route('admin.homework.store'), [
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'title' => 'Fractions and Decimals Assignment',
        'description' => 'Solve problems on page 45.',
        'due_on_bs' => '2083-08-20',
        'attachment' => UploadedFile::fake()->create('worksheet.pdf', 100, 'application/pdf'),
    ]);

    $homework = Homework::where('title', 'Fractions and Decimals Assignment')->first();
    expect($homework)->not->toBeNull();

    $response->assertRedirect(route('admin.homework.show', $homework));

    expect($homework->due_on_bs)->toBe('2083-08-20')
        ->and($homework->attachment)->not->toBeNull();

    Storage::disk('local')->assertExists($homework->attachment);
    Storage::disk('public')->assertMissing($homework->attachment);
});

it('rejects an image attachment with more pixels than can be decoded, however small the file', function () {
    Storage::fake('local');
    $this->s['g5a']->update(['class_teacher_id' => $this->teacherStaff->id]);
    $this->actingAs(schoolAdmin());

    $this->post(route('admin.homework.store'), [
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'title' => 'Map work',
        'description' => 'Label the rivers.',
        'due_on_bs' => '2083-08-20',
        'attachment' => pngDeclaring(8000, 8000, 'map.png'),
    ])->assertSessionHasErrors(['attachment' => 'The attachment is too large to process. Use an image of at most 16 megapixels (for example 4000 × 4000 pixels), with no side longer than 8000 pixels.']);

    expect(Homework::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('displays homework details and allows marking as reviewed', function () {
    $this->actingAs(schoolAdmin());

    $homework = Homework::create([
        'school_id' => current_school()->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'staff_id' => $this->teacherStaff->id,
        'title' => 'Algebra Linear Equations',
        'description' => 'Practice textbook page 52.',
        'assigned_on' => now()->toDateString(),
        'due_on' => now()->addDay()->toDateString(),
        'due_on_bs' => '2083-08-18',
        'status' => 'assigned',
    ]);

    $this->get(route('admin.homework.show', $homework))
        ->assertOk()
        ->assertSee('Algebra Linear Equations')
        ->assertSee('Practice textbook page 52.')
        ->assertSee('Mark as Reviewed');

    $this->post(route('admin.homework.toggle-status', $homework))
        ->assertRedirect();

    expect($homework->fresh()->status)->toBe('reviewed');
});

it('exposes homework via mobile API for students and parents', function () {
    Homework::create([
        'school_id' => current_school()->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'staff_id' => $this->teacherStaff->id,
        'title' => 'Mobile API Homework Test',
        'description' => 'Test mobile app endpoint.',
        'assigned_on' => now()->toDateString(),
        'due_on' => now()->addDay()->toDateString(),
        'due_on_bs' => '2083-08-19',
        'status' => 'assigned',
    ]);

    $this->getJson(route('api.homework.index'))->assertUnauthorized(); // signed-in only
    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $response = $this->getJson(route('api.homework.index', [
        'section_id' => $this->s['g5a']->id,
    ]));

    $response->assertOk()
        ->assertJsonPath('data.0.title', 'Mobile API Homework Test')
        ->assertJsonPath('data.0.subject', 'Compulsory Mathematics')
        ->assertJsonPath('data.0.due_on_bs', '2083-08-19');
});

it('keeps teachers to their own classes and their own homework', function () {
    $mine = teacher();
    $me = StaffMember::create(['name' => 'Me', 'user_id' => $mine->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $me->id]);
    $base = ['subject_id' => $this->subject->id, 'title' => 'T', 'description' => 'D', 'due_on_bs' => '2083-08-20'];

    $this->actingAs($mine)->post(route('admin.homework.store'), [...$base, 'section_id' => $this->s['g5b']->id])->assertForbidden();
    $this->actingAs($mine)->post(route('admin.homework.store'), [...$base, 'section_id' => $this->s['g5a']->id])->assertRedirect();
    expect(Homework::where('staff_id', $me->id)->count())->toBe(1);

    $theirs = Homework::create([
        'academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id, 'staff_id' => $this->teacherStaff->id, 'title' => 'Theirs', 'description' => 'x',
        'assigned_on' => today(), 'due_on' => today()->addDay(),
    ]);
    $this->actingAs($mine)->delete(route('admin.homework.destroy', $theirs))->assertForbidden();
    expect($theirs->fresh())->not->toBeNull();
});

it('refuses to credit homework to someone else when the user has no staff record', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.homework.store'), [
        'section_id' => $this->s['g5a']->id, 'subject_id' => $this->subject->id, 'title' => 'T', 'description' => 'D', 'due_on_bs' => '2083-08-20',
    ])->assertSessionHasErrors('section_id');
    expect(Homework::count())->toBe(0);
});

it('lets a teacher assign homework from the app to their own sections only', function () {
    $mine = teacher();
    $me = StaffMember::create(['name' => 'Me', 'user_id' => $mine->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $me->id]);
    Sanctum::actingAs($mine, ['portal']);

    $this->getJson('/api/v1/homework/options')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->s['g5a']->id)
        ->assertJsonPath('data.0.subjects.0.name', 'Compulsory Mathematics');

    $body = ['subject_id' => $this->subject->id, 'title' => 'Exercise 4.1', 'description' => 'Questions 1 to 10', 'due_on' => now()->addDays(2)->toDateString()];
    $this->postJson('/api/v1/homework', [...$body, 'section_id' => $this->s['g5a']->id])->assertCreated();
    $this->postJson('/api/v1/homework', [...$body, 'section_id' => $this->s['g5b']->id])->assertForbidden();
    expect(Homework::where('staff_id', $me->id)->count())->toBe(1);
});
