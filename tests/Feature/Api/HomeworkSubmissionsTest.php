<?php

use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Services\Homework\HomeworkSubmissions;
use App\Services\ModuleManager;
use App\Services\Privacy\StudentEraser;
use App\Services\SettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-23 10:10:00'); // a Monday
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->mina = makeStudent('Mina', $this->s['g5a'], $this->s['year'], 2);
    $this->hari = makeStudent('Hari', $this->s['g5b'], $this->s['year'], 1, ['gender' => 'male']);
    $this->parent = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9801111111']);
    $this->sita->guardians()->attach($this->parent->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->sita->school_id]);
    $this->teacher = teacher(['name' => 'Gita Miss']);
    $staff = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->teacher->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    $maths = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Maths', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $this->homework = Homework::create([
        'academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'section_id' => $this->s['g5a']->id,
        'subject_id' => $maths->id, 'staff_id' => $staff->id, 'title' => 'Fractions', 'description' => 'Page 45',
        'assigned_on' => today(), 'due_on' => today()->addDay(), 'due_on_bs' => '2083-08-08',
    ]);
    $this->url = "/api/v1/portal/homework/{$this->homework->id}";
    $this->send = fn (array $fields) => $this->post("{$this->url}/submission", $fields, ['Accept' => 'application/json']);
    $this->photo = fn (string $name = 'page.jpg') => UploadedFile::fake()->image($name, 900, 1200);
});

it('lets a parent send photos of finished homework, kept on the private disk', function () {
    Storage::fake('local');
    Storage::fake('public');
    Sanctum::actingAs($this->parent, ['portal']);

    ($this->send)(['photos' => [($this->photo)(), ($this->photo)('page-2.png')], 'note' => 'Done with Sita.'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'submitted')
        ->assertJsonPath('data.can_submit', true)
        ->assertJsonPath('data.submission.note', 'Done with Sita.')
        ->assertJsonPath('data.submission.submitted_by', 'guardian')
        ->assertJsonPath('data.submission.submitted_by_name', 'Ram Testkumar')
        ->assertJsonCount(2, 'data.submission.photos');

    $submission = HomeworkSubmission::sole();
    expect($submission->student_id)->toBe($this->sita->id)
        ->and($submission->submittedBy->is($this->parent))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
    foreach ($submission->photos as $path) {
        Storage::disk('local')->assertExists($path);
    }
    $this->getJson('/api/v1/homework')->assertOk()->assertJsonPath('data.0.submission_status', 'submitted');
});

it('lets the student send it and replace it until the teacher has seen it', function () {
    Storage::fake('local');
    Sanctum::actingAs($this->sita, ['portal']);

    ($this->send)(['photos' => [($this->photo)()]])->assertCreated()->assertJsonPath('data.submission.submitted_by', 'student');
    $first = HomeworkSubmission::sole()->photos[0];
    ($this->send)(['photos' => [($this->photo)('again.jpg')]])->assertOk();

    Storage::disk('local')->assertMissing($first);
    expect(HomeworkSubmission::count())->toBe(1);

    app(HomeworkSubmissions::class)->markSeen(HomeworkSubmission::sole(), $this->teacher, null);
    ($this->send)(['photos' => [($this->photo)('late.jpg')]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photos' => 'The teacher has already seen this homework, so it can no longer be changed.']);
    $this->getJson("{$this->url}/submission")->assertOk()->assertJsonPath('data.status', 'seen')->assertJsonPath('data.can_submit', false);
});

it('shows the class teacher who has sent it and who has not, and lets them mark it seen with a comment', function () {
    Storage::fake('local');
    Sanctum::actingAs($this->parent, ['portal']);
    ($this->send)(['photos' => [($this->photo)()]])->assertCreated();

    Sanctum::actingAs($this->teacher, ['portal']);
    $list = $this->getJson("{$this->url}/submissions")->assertOk()
        ->assertJsonPath('data.counts', ['class_size' => 2, 'submitted' => 1, 'seen' => 0, 'not_submitted' => 1])
        ->assertJsonPath('data.submissions.0.student.name', 'Sita Testkumar')
        ->assertJsonPath('data.not_submitted', [['id' => $this->mina->id, 'name' => 'Mina Testkumar', 'roll_no' => 2]])
        ->json('data');
    $this->get($list['submissions'][0]['photos'][0])->assertOk();

    $this->postJson("/api/v1/portal/homework-submissions/{$list['submissions'][0]['id']}/seen", ['comment' => 'Well done, Sita!'])
        ->assertOk()->assertJsonPath('data.seen', true)->assertJsonPath('data.seen_by', 'Gita Miss');

    expect(HomeworkSubmission::sole()->only(['seen_by', 'teacher_comment']))->toBe(['seen_by' => $this->teacher->id, 'teacher_comment' => 'Well done, Sita!'])
        ->and(AuditLog::where('action', 'homework.submission_seen')->sole()->auditable_id)->toBe($list['submissions'][0]['id']);
    Sanctum::actingAs($this->parent, ['portal']);
    $this->getJson("{$this->url}/submission")->assertJsonPath('data.submission.teacher_comment', 'Well done, Sita!');
    $this->getJson('/api/v1/homework')->assertJsonPath('data.0.submission_status', 'seen')->assertJsonPath('data.0.teacher_comment', 'Well done, Sita!');
});

it('lets school admins see the submissions of any class', function () {
    Sanctum::actingAs(schoolAdmin(), ['portal']);

    $this->getJson("{$this->url}/submissions")->assertOk()->assertJsonPath('data.counts.not_submitted', 2);
});

it('keeps parents and students to homework of their own child\'s class', function () {
    Storage::fake('local');
    $hariParent = Guardian::create(['name' => 'Shyam Testkumar', 'phone' => '9802222222']);
    $this->hari->guardians()->attach($hariParent->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->hari->school_id]);

    Sanctum::actingAs($hariParent, ['portal']); // Hari is in Grade 5 B, the homework is for 5 A
    $this->getJson("{$this->url}/submission")->assertForbidden();
    ($this->send)(['photos' => [($this->photo)()]])->assertForbidden();

    Sanctum::actingAs($this->parent, ['portal']); // someone else's child
    ($this->send)(['photos' => [($this->photo)()], 'student' => $this->mina->id])->assertForbidden();

    Sanctum::actingAs($this->hari, ['portal']);
    $this->getJson("{$this->url}/submission")->assertForbidden();

    Sanctum::actingAs($this->teacher, ['portal']);
    ($this->send)(['photos' => [($this->photo)()]])->assertForbidden();
    expect(HomeworkSubmission::count())->toBe(0);
});

it('keeps teachers to submissions of their own classes', function () {
    $submission = HomeworkSubmission::create(['homework_id' => $this->homework->id, 'student_id' => $this->sita->id, 'photos' => ['x.webp'], 'submitted_at' => now()]);
    $otherTeacher = teacher();
    StaffMember::create(['name' => 'Other Sir', 'user_id' => $otherTeacher->id, 'status' => 'active']);

    foreach ([$otherTeacher, accountant(), $this->parent] as $account) {
        Sanctum::actingAs($account, ['portal']);
        $this->getJson("{$this->url}/submissions")->assertForbidden();
        $this->postJson("/api/v1/portal/homework-submissions/{$submission->id}/seen")->assertForbidden();
    }
    expect($submission->fresh()->seen_at)->toBeNull();
});

it('does not find another school\'s homework or submissions', function () {
    $this->actAsSchool($this->makeSchool('everest'));
    $s = schoolStructure();
    $student = makeStudent('Foreign', $s['g5a'], $s['year']);
    $subject = Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Maths', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $foreign = Homework::create([
        'academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id,
        'staff_id' => StaffMember::create(['name' => 'Foreign Sir', 'status' => 'active'])->id, 'title' => 'Theirs', 'description' => 'x',
        'assigned_on' => today(), 'due_on' => today(),
    ]);
    $submission = HomeworkSubmission::create(['homework_id' => $foreign->id, 'student_id' => $student->id, 'photos' => ['x.webp'], 'submitted_at' => now()]);
    $this->actAsSchool($this->school);

    Sanctum::actingAs($this->parent, ['portal']);
    $this->getJson("/api/v1/portal/homework/{$foreign->id}/submission")->assertNotFound();
    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $this->getJson("/api/v1/portal/homework/{$foreign->id}/submissions")->assertNotFound();
    $this->postJson("/api/v1/portal/homework-submissions/{$submission->id}/seen")->assertNotFound();
});

it('checks the photos and the note', function (array $fields, string $field, string $message) {
    Storage::fake('local');
    Sanctum::actingAs($this->parent, ['portal']);

    ($this->send)($fields)->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
    expect(HomeworkSubmission::count())->toBe(0);
})->with([
    'no photo' => [[], 'photos', 'The photos field is required.'],
    'four photos' => [fn () => ['photos' => array_map(fn ($i) => ($this->photo)("p{$i}.jpg"), range(1, 4))], 'photos', 'The photos field must not have more than 3 items.'],
    'not an image' => [fn () => ['photos' => [UploadedFile::fake()->create('work.pdf', 100, 'application/pdf')]], 'photos.0', 'The photo field must be an image.'],
    'a GIF' => [fn () => ['photos' => [UploadedFile::fake()->image('work.gif')]], 'photos.0', 'The photo field must be a file of type: jpg, jpeg, png, webp.'],
    'over 5 MB' => [fn () => ['photos' => [UploadedFile::fake()->image('big.jpg')->size(5121)]], 'photos.0', 'The photo field must not be greater than 5120 kilobytes.'],
    'too many pixels' => [fn () => ['photos' => [pngDeclaring(8000, 8000)]], 'photos.0', 'The photo is too large to process.'],
    'a long note' => [fn () => ['photos' => [($this->photo)()], 'note' => str_repeat('a', 501)], 'note', 'The note field must not be greater than 500 characters.'],
]);

it('serves the photos only through signed links that expire within the hour', function () {
    Storage::fake('local');
    Sanctum::actingAs($this->parent, ['portal']);
    $url = ($this->send)(['photos' => [($this->photo)()]])->json('data.submission.photos.0');
    $submission = HomeworkSubmission::sole();

    expect($url)->toContain('/media/homework-submission/')->toContain('signature=');
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('media.homework-submission', ['submission' => $submission->id, 'photo' => 0]))->assertForbidden(); // not signed
    $this->get('/storage/'.$submission->photos[0])->assertNotFound();
    $this->travelTo('2026-11-23 11:00:01');
    $this->get($url)->assertForbidden();
});

it('answers 404 when the school does not use homework', function () {
    app(ModuleManager::class)->override($this->school, 'homework', false);
    Sanctum::actingAs($this->parent, ['portal']);

    $this->getJson("{$this->url}/submission")->assertNotFound();
});

it('stops families sending photos when the school switches submissions off, while teachers still check those already sent', function () {
    $submission = HomeworkSubmission::create(['homework_id' => $this->homework->id, 'student_id' => $this->sita->id, 'photos' => ['x.webp'], 'submitted_at' => now()]);
    app(SettingsService::class)->set(['feature_homework_submissions' => '0']);

    foreach ([$this->parent, $this->mina] as $account) {
        Sanctum::actingAs($account, ['portal']);
        $this->getJson("{$this->url}/submission")->assertNotFound()->assertJsonPath('message', 'This school does not use this feature.');
        ($this->send)(['photos' => [($this->photo)()]])->assertNotFound();
        expect($this->getJson('/api/v1/portal/overview')->json('data.features'))->toContain('homework')->not->toContain('homework_submissions');
    }

    Sanctum::actingAs($this->teacher, ['portal']);
    $this->getJson('/api/v1/portal/overview')->assertJsonPath('data.recent_homework.0.submissions', 1);
    $this->getJson("{$this->url}/submissions")->assertOk()->assertJsonPath('data.counts.submitted', 1);
    $this->postJson("/api/v1/portal/homework-submissions/{$submission->id}/seen")->assertOk();
    expect(HomeworkSubmission::count())->toBe(1);
});

it('deletes the photos with the homework and when a student\'s data is erased', function () {
    Storage::fake('local');
    $photos = fn () => array_map(fn () => ($this->photo)(), [1]);
    $service = app(HomeworkSubmissions::class);
    $sita = $service->submit($this->homework, $this->sita, $this->parent, $photos(), null);
    $mina = $service->submit($this->homework, $this->mina, $this->mina, $photos(), null);

    app(StudentEraser::class)->erase($this->mina);
    Storage::disk('local')->assertMissing($mina->photos[0]);
    Storage::disk('local')->assertExists($sita->photos[0]);
    expect(HomeworkSubmission::pluck('student_id')->all())->toBe([$this->sita->id]);

    $this->actingAs(schoolAdmin())->delete(route('admin.homework.destroy', $this->homework))->assertRedirect();
    Storage::disk('local')->assertMissing($sita->photos[0]);
    expect(HomeworkSubmission::count())->toBe(0);
});
