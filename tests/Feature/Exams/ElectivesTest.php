<?php

use App\Models\AuditLog;
use App\Models\ElectiveChoice;
use App\Models\Enrollment;
use App\Models\ExamSchedule;
use App\Models\ExamTerm;
use App\Models\Guardian;
use App\Models\Mark;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Services\Exams\ResultService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1)->enrollments()->first();
    $this->bimal = makeStudent('Bimal', $this->s['g5a'], $this->s['year'], 2)->enrollments()->first();
    $this->eng = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'English', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35, 'sort_order' => 1]);
    $this->optMath = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Optional Mathematics', 'kind' => 'elective', 'elective_group' => 'Optional I', 'elective_picks' => 1,
        'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35, 'sort_order' => 2]);
    $this->computer = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Computer Science', 'code' => 'CS', 'kind' => 'elective', 'elective_group' => 'Optional I', 'elective_picks' => 1,
        'credit_hours' => 4, 'theory_full_marks' => 50, 'theory_pass_marks' => 17.5, 'practical_full_marks' => 50, 'practical_pass_marks' => 17.5, 'sort_order' => 3]);
    $this->term = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'First terminal', 'weightage' => 100, 'sort_order' => 1]);
});

function electiveMark(ExamTerm $term, Enrollment $enrollment, Subject $subject, ?float $theory, ?float $practical = null): void
{
    Mark::create(['exam_term_id' => $term->id, 'enrollment_id' => $enrollment->id, 'subject_id' => $subject->id, 'theory' => $theory, 'practical' => $practical]);
}

function chooseElectives(Enrollment $enrollment, Subject ...$subjects): void
{
    foreach ($subjects as $subject) {
        ElectiveChoice::create(['enrollment_id' => $enrollment->id, 'subject_id' => $subject->id]);
    }
}

function electiveParent(Enrollment $enrollment): Guardian
{
    $guardian = Guardian::create(['name' => 'Hari Testkumar', 'phone' => '98'.random_int(10000000, 99999999)]);
    $guardian->forceFill(['app_pin' => Hash::make('246810')])->save();
    $enrollment->student->guardians()->attach($guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $enrollment->school_id]);
    Sanctum::actingAs($guardian, ['portal']);

    return $guardian;
}

it('grades each student only on the subjects they take', function () {
    chooseElectives($this->asha, $this->optMath);
    chooseElectives($this->bimal, $this->computer);
    electiveMark($this->term, $this->asha, $this->eng, 90);       // A+ 4.0
    electiveMark($this->term, $this->asha, $this->optMath, 80);   // A 3.6
    electiveMark($this->term, $this->bimal, $this->eng, 90);
    electiveMark($this->term, $this->bimal, $this->computer, 45, 45); // 90% A+

    [$asha, $bimal] = app(ResultService::class)->forTerm($this->term, $this->s['g5a'])['results']->all();

    expect(array_keys($asha->subjects))->toBe([$this->eng->id, $this->optMath->id])
        ->and($asha->gpa)->toBe(3.8)->and($asha->full)->toBe(200.0)->and($asha->complete)->toBeTrue()->and($asha->rank)->toBe(2)
        ->and(array_keys($bimal->subjects))->toBe([$this->eng->id, $this->computer->id])
        ->and($bimal->gpa)->toBe(4.0)->and($bimal->rank)->toBe(1);
});

it('withholds the result of a student with no elective choice instead of grading NG', function () {
    chooseElectives($this->asha, $this->optMath);
    electiveMark($this->term, $this->asha, $this->eng, 90);
    electiveMark($this->term, $this->asha, $this->optMath, 80);
    electiveMark($this->term, $this->bimal, $this->eng, 90);

    [$asha, $bimal] = app(ResultService::class)->forTerm($this->term, $this->s['g5a'])['results']->all();

    expect($bimal->isWithheld())->toBeTrue()->and($bimal->missingElectives)->toBe(['Optional I' => 1])
        ->and($bimal->gpa)->toBeNull()->and($bimal->rank)->toBeNull()->and($bimal->complete)->toBeFalse()
        ->and(array_keys($bimal->subjects))->toBe([$this->eng->id])
        ->and($bimal->subjects[$this->eng->id]['grade']->finalGrade->letter)->toBe('A+')
        ->and($asha->rank)->toBe(1);

    $this->actingAs(schoolAdmin());
    $this->get("/admin/exams/results?term={$this->term->id}&section={$this->s['g5a']->id}")
        ->assertOk()->assertSee('Elective not chosen: Optional I')->assertSee('Withheld');
    $this->get(route('admin.exams.results.marksheet', [$this->bimal, 'term' => $this->term->id, 'lang' => 'ne']))
        ->assertOk()->assertSee('नतिजा रोकिएको')->assertDontSee('Optional Mathematics')->assertDontSee('Computer Science');
    $this->get(route('admin.exams.results.marksheet', [$this->asha, 'term' => $this->term->id]))
        ->assertOk()->assertSee('Optional Mathematics')->assertDontSee('Computer Science')->assertDontSee('Result withheld');
});

it('lists only the students who take an elective for marks entry, on the web and in the app', function () {
    chooseElectives($this->asha, $this->optMath);
    $q = ['term' => $this->term->id, 'section' => $this->s['g5a']->id, 'subject' => $this->optMath->id];

    $this->actingAs(schoolAdmin())->get(route('admin.exams.marks.edit', $q))->assertOk()->assertSee('Asha')->assertDontSee('Bimal');
    $this->put(route('admin.exams.marks.update'), [...$q, 'marks' => [$this->bimal->id => ['theory' => 50]]])->assertSessionHasErrors('marks');
    expect(Mark::count())->toBe(0);

    $user = teacher();
    $staff = StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active']);
    SubjectTeacher::create(['academic_year_id' => $this->s['year']->id, 'subject_id' => $this->optMath->id, 'section_id' => $this->s['g5a']->id, 'staff_id' => $staff->id]);
    Sanctum::actingAs($user, ['portal']);

    $this->getJson('/api/v1/portal/marks/options')->assertOk()->assertJsonPath('data.subjects.0.elective', true);
    $this->getJson('/api/v1/portal/marks?'.http_build_query($q))->assertOk()
        ->assertJsonCount(1, 'data.students')->assertJsonPath('data.students.0.enrollment_id', $this->asha->id)->assertJsonPath('data.elective', true);
    $this->putJson('/api/v1/portal/marks', [...$q, 'marks' => [$this->bimal->id => ['theory' => 50]]])->assertJsonValidationErrors('marks');
    $this->putJson('/api/v1/portal/marks', [...$q, 'marks' => [$this->asha->id => ['theory' => 50]]])->assertOk()->assertJsonPath('data.saved', 1);
});

it('saves elective choices from the section grid and refuses more than a group allows', function () {
    $this->actingAs(schoolAdmin());
    $url = route('admin.exams.electives.update', $this->s['g5a']);

    $this->get(route('admin.exams.electives.edit', ['section' => $this->s['g5a']->id]))
        ->assertOk()->assertSee('Optional I · pick 1')->assertSee('Needs: Optional I');

    $this->put($url, ['choices' => [$this->asha->id => [$this->optMath->id], $this->bimal->id => [$this->computer->id]]])
        ->assertRedirect()->assertSessionHas('success', 'Elective choices saved: 2 added, 0 removed.');
    expect(ElectiveChoice::count())->toBe(2)->and(AuditLog::where('action', 'electives.saved')->exists())->toBeTrue();

    $this->put($url, ['choices' => [$this->asha->id => [$this->optMath->id, $this->computer->id]]])
        ->assertSessionHasErrors(['choices' => 'Asha Testkumar: choose at most 1 from Optional I (2 ticked).']);
    $this->put($url, ['choices' => [$this->asha->id => [$this->eng->id]]])->assertSessionHasErrors('choices'); // compulsory
    expect(ElectiveChoice::where('enrollment_id', $this->asha->id)->pluck('subject_id')->all())->toBe([$this->optMath->id]);

    // An untouched row on the sheet means "no electives".
    $this->put($url, ['choices' => [$this->asha->id => [$this->optMath->id]]])->assertSessionHas('success', 'Elective choices saved: 0 added, 1 removed.');
    expect(ElectiveChoice::where('enrollment_id', $this->bimal->id)->exists())->toBeFalse();
});

it('will not drop an elective that has published marks', function () {
    chooseElectives($this->asha, $this->optMath);
    electiveMark($this->term, $this->asha, $this->optMath, 70);
    $this->term->forceFill(['published_at' => now()])->save();

    $this->actingAs(schoolAdmin())->put(route('admin.exams.electives.update', $this->s['g5a']), ['choices' => [$this->asha->id => []]])
        ->assertSessionHasErrors(['choices' => 'Asha Testkumar has published marks in Optional Mathematics. Unpublish that exam before removing the subject.']);
    expect(ElectiveChoice::count())->toBe(1);
});

it('exports and imports the elective sheet as CSV', function () {
    chooseElectives($this->asha, $this->optMath);
    $this->actingAs(schoolAdmin());

    $csv = $this->get(route('admin.exams.electives.export', $this->s['g5a']))->assertOk()->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBF")->toContain('admission_no,name,"Optional Mathematics",CS')->toContain('"Asha Testkumar",yes,');

    $file = fn (array $rows) => UploadedFile::fake()->createWithContent('electives.csv', implode("\n", array_map(fn ($r) => implode(',', $r), $rows))."\n");
    $header = ['admission_no', 'name', 'Optional Mathematics', 'cs'];

    $this->post(route('admin.exams.electives.import', $this->s['g5a']), ['file' => $file([$header, [$this->asha->student->admission_no, 'Asha', '', 'yes'], ['NOPE-1', 'Ghost', 'yes', '']])])
        ->assertSessionHas('import_errors', fn ($errors) => str_contains($errors[0], 'no student with admission number "NOPE-1"'));
    expect(ElectiveChoice::where('enrollment_id', $this->asha->id)->pluck('subject_id')->all())->toBe([$this->optMath->id]);

    $this->post(route('admin.exams.electives.import', $this->s['g5a']), ['file' => $file([$header,
        [$this->asha->student->admission_no, 'Asha', '', 'yes'],
        [$this->bimal->student->admission_no, 'Bimal', 'x', ''],
    ])])->assertSessionHas('success', 'Elective choices saved: 2 added, 1 removed.');
    expect(ElectiveChoice::where('enrollment_id', $this->asha->id)->pluck('subject_id')->all())->toBe([$this->computer->id])
        ->and(ElectiveChoice::where('enrollment_id', $this->bimal->id)->pluck('subject_id')->all())->toBe([$this->optMath->id]);
});

it('carries elective choices over on promotion and can copy them from last year', function () {
    $g6OptMath = Subject::create(['school_class_id' => $this->s['g6']->id, 'name' => 'Optional Mathematics', 'kind' => 'elective', 'elective_group' => 'Optional I', 'elective_picks' => 1, 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $g6Computer = Subject::create(['school_class_id' => $this->s['g6']->id, 'name' => 'Computer Studies', 'code' => 'cs', 'kind' => 'elective', 'elective_group' => 'Optional I', 'elective_picks' => 1, 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    chooseElectives($this->asha, $this->optMath);
    chooseElectives($this->bimal, $this->computer);

    $this->actingAs(schoolAdmin())->post('/admin/students/promote', [
        'from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id,
        'to_year_id' => $this->s['next']->id, 'to_class_id' => $this->s['g6']->id,
    ])->assertSessionHasNoErrors();

    $next = Enrollment::inYear($this->s['next'])->get()->keyBy('student_id');
    $ashaNext = $next[$this->asha->student_id];
    expect(ElectiveChoice::where('enrollment_id', $ashaNext->id)->pluck('subject_id')->all())->toBe([$g6OptMath->id])               // same name
        ->and(ElectiveChoice::where('enrollment_id', $next[$this->bimal->student_id]->id)->pluck('subject_id')->all())->toBe([$g6Computer->id]); // same code

    // "Copy from last year" fills in students who have no choices yet.
    ElectiveChoice::where('enrollment_id', $ashaNext->id)->delete();
    $this->s['year']->update(['is_current' => false]);
    $this->s['next']->update(['is_current' => true]);
    $this->post(route('admin.exams.electives.copy-previous', $this->s['g6a']))->assertSessionHas('success', 'Copied 1 elective choices from last year.');
    expect(ElectiveChoice::where('enrollment_id', $ashaNext->id)->pluck('subject_id')->all())->toBe([$g6OptMath->id]);
});

it('saves elective subjects with a shared group and keeps results stable when a subject changes kind', function () {
    $this->actingAs(schoolAdmin());

    // A new subject in an existing group (any spelling) joins it, and its "picks" apply to the whole group.
    $this->post(route('admin.exams.subjects.store'), ['school_class_id' => $this->s['g5']->id, 'name' => 'Accountancy', 'kind' => 'elective', 'elective_group' => 'optional i', 'elective_picks' => 2,
        'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35])->assertSessionHasNoErrors();
    expect(Subject::where('name', 'Accountancy')->first())->elective_group->toBe('Optional I')->elective_picks->toBe(2)
        ->and($this->optMath->fresh()->elective_picks)->toBe(2);

    // Compulsory → elective: the students who already have marks keep it.
    $music = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Music', 'credit_hours' => 2, 'theory_full_marks' => 50, 'theory_pass_marks' => 17.5]);
    electiveMark($this->term, $this->asha, $music, 40);
    $form = ['school_class_id' => $this->s['g5']->id, 'name' => 'Music', 'credit_hours' => 2, 'theory_full_marks' => 50, 'theory_pass_marks' => 17.5];
    $this->put(route('admin.exams.subjects.update', $music), [...$form, 'kind' => 'elective'])
        ->assertSessionHas('success', fn ($m) => str_contains($m, '1 students who already have marks in it keep it'));
    expect(ElectiveChoice::where('subject_id', $music->id)->pluck('enrollment_id')->all())->toBe([$this->asha->id]);

    // Elective → compulsory: the whole class takes it, the choices go.
    $this->put(route('admin.exams.subjects.update', $music), [...$form, 'kind' => 'compulsory'])->assertSessionHasNoErrors();
    expect(ElectiveChoice::where('subject_id', $music->id)->exists())->toBeFalse()
        ->and($music->fresh()->elective_group)->toBeNull();
});

it('shows parents results and exam papers for the subjects their child takes', function () {
    chooseElectives($this->asha, $this->optMath);
    electiveMark($this->term, $this->asha, $this->eng, 90);
    electiveMark($this->term, $this->asha, $this->optMath, 80);
    electiveMark($this->term, $this->bimal, $this->eng, 90);
    $this->term->forceFill(['published_at' => now(), 'routine_published_at' => now()])->save();
    foreach ([$this->eng, $this->optMath, $this->computer] as $i => $subject) {
        ExamSchedule::create(['exam_term_id' => $this->term->id, 'school_class_id' => $this->s['g5']->id, 'subject_id' => $subject->id,
            'exam_date' => now()->addDays($i + 1)->toDateString(), 'starts_at' => '10:00', 'ends_at' => '13:00']);
    }

    electiveParent($this->asha);
    $this->getJson('/api/v1/portal/results')->assertOk()
        ->assertJsonCount(2, 'data.terms.0.subjects')
        ->assertJsonPath('data.terms.0.subjects.1.name', 'Optional Mathematics')
        ->assertJsonPath('data.terms.0.withheld', false)
        ->assertJsonPath('data.terms.0.gpa', 3.8);
    expect(collect($this->getJson('/api/v1/portal/exams')->json('data.0.papers'))->pluck('subject')->all())->toBe(['English', 'Optional Mathematics']);

    electiveParent($this->bimal);
    $this->getJson('/api/v1/portal/results')->assertOk()
        ->assertJsonPath('data.terms.0.withheld', true)
        ->assertJsonPath('data.terms.0.grade', '–')
        ->assertJsonPath('data.terms.0.gpa', null)
        ->assertJsonPath('data.terms.0.missing_electives', ['Optional I']);
});

it('keeps the electives screen to admins of the school', function () {
    $this->actingAs(teacher())->get(route('admin.exams.electives.edit'))->assertForbidden();

    $this->actAsSchool($this->makeSchool('other'));
    $this->actingAs(schoolAdmin())->put(route('admin.exams.electives.update', $this->s['g5a']->id), ['choices' => []])->assertNotFound();
});

it('explains an elective nobody takes yet on the marks sheet', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.exams.marks.edit', ['term' => $this->term->id, 'section' => $this->s['g5a']->id, 'subject' => $this->computer->id]))
        ->assertOk()->assertSee('Nobody in Grade 5 – A takes Computer Science yet')->assertSee('Choose electives');
    $this->get(route('admin.exams.electives.edit'))->assertOk()->assertSee('Pick a section');
    $this->get(route('admin.exams.electives.edit', ['section' => $this->s['g6a']->id]))->assertOk()->assertSee('Grade 6 has no elective subjects');
});
