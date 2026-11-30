<?php

use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Services\Exams\ResultService;
use App\Services\ModuleManager;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1);
    $this->bimal = makeStudent('Bimal', $this->s['g5a'], $this->s['year'], 2);
    $this->chiran = makeStudent('Chiran', $this->s['g5a'], $this->s['year'], 3);
    $this->sci = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Science', 'name_np' => 'विज्ञान', 'credit_hours' => 4, 'theory_full_marks' => 75, 'theory_pass_marks' => 26.25, 'practical_full_marks' => 25, 'practical_pass_marks' => 8.75]);
    $this->eng = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'English', 'credit_hours' => 5, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $this->first = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'First terminal', 'weightage' => 40, 'sort_order' => 1, 'result_on' => '2026-08-20']);
    $this->final = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'Final', 'weightage' => 60, 'sort_order' => 2]);
});

function enrollmentOf($student)
{
    return $student->enrollments()->first();
}

function giveMarks(ExamTerm $term, $student, Subject $subject, ?float $th, ?float $pr = null, bool $absent = false): void
{
    Mark::create(['exam_term_id' => $term->id, 'enrollment_id' => enrollmentOf($student)->id, 'subject_id' => $subject->id, 'theory' => $th, 'practical' => $pr, 'absent' => $absent]);
}

it('lets an admin manage subjects and exam terms', function () {
    $this->actingAs(schoolAdmin());

    $this->post('/admin/exams/subjects', ['school_class_id' => $this->s['g6']->id, 'name' => 'Maths', 'credit_hours' => 5, 'theory_full_marks' => 100, 'theory_pass_marks' => 35])
        ->assertRedirect();
    expect(Subject::where('name', 'Maths')->first()->practical_full_marks)->toBe(0.0);
    $this->post('/admin/exams/subjects', ['school_class_id' => $this->s['g6']->id, 'name' => 'Maths', 'credit_hours' => 5, 'theory_full_marks' => 100, 'theory_pass_marks' => 120])
        ->assertSessionHasErrors(['name', 'theory_pass_marks']);
    $this->get('/admin/exams/subjects')->assertOk()->assertSee('Maths')->assertSee('Science');

    $this->post('/admin/exams/terms', ['academic_year_id' => $this->s['year']->id, 'name' => 'Second terminal', 'weightage' => 20, 'result_on_bs' => '2083-08-01'])->assertRedirect();
    expect(ExamTerm::where('name', 'Second terminal')->first()->result_on)->not->toBeNull();
    $this->get('/admin/exams/terms')->assertOk()->assertSee('Second terminal');
    $this->get('/admin/exams')->assertOk()->assertSee('First terminal');
});

it('blocks deleting subjects and terms that have marks', function () {
    giveMarks($this->first, $this->asha, $this->eng, 50);
    $this->actingAs(schoolAdmin());

    $this->delete("/admin/exams/subjects/{$this->eng->id}")->assertSessionHas('error');
    $this->delete("/admin/exams/terms/{$this->first->id}")->assertSessionHas('error');
    $this->delete("/admin/exams/terms/{$this->final->id}")->assertRedirect();
    expect(ExamTerm::count())->toBe(1);
});

it('lets a teacher enter marks only for assigned subjects and sections', function () {
    $user = teacher();
    $staff = StaffMember::create(['name' => $user->name, 'user_id' => $user->id, 'status' => 'active']);
    $this->actingAs(schoolAdmin())->put("/admin/exams/assignments/{$this->s['g5a']->id}", ['teachers' => [$this->sci->id => $staff->id]])->assertRedirect();
    expect(SubjectTeacher::count())->toBe(1);

    $this->actingAs($user);
    $this->get('/admin/exams')->assertOk()->assertSee('Science');
    $this->get("/admin/exams/marks?term={$this->first->id}&section={$this->s['g5a']->id}&subject={$this->sci->id}")->assertOk()->assertSee('Asha');

    $e = enrollmentOf($this->asha)->id;
    $this->put('/admin/exams/marks', ['term' => $this->first->id, 'section' => $this->s['g5a']->id, 'subject' => $this->sci->id, 'marks' => [$e => ['theory' => 60, 'practical' => 20]]])->assertRedirect();
    expect(Mark::first())->theory->toBe(60.0)->practical->toBe(20.0)->entered_by->toBe($user->id);

    // Over full marks.
    $this->put('/admin/exams/marks', ['term' => $this->first->id, 'section' => $this->s['g5a']->id, 'subject' => $this->sci->id, 'marks' => [$e => ['theory' => 80]]])->assertSessionHasErrors();
    // Not assigned: other subject, other section.
    $this->put('/admin/exams/marks', ['term' => $this->first->id, 'section' => $this->s['g5a']->id, 'subject' => $this->eng->id, 'marks' => [$e => ['theory' => 60]]])->assertForbidden();
    $this->put('/admin/exams/marks', ['term' => $this->first->id, 'section' => $this->s['g5b']->id, 'subject' => $this->sci->id, 'marks' => []])->assertForbidden();
    // Admin-only pages.
    $this->get('/admin/exams/results')->assertForbidden();
    $this->get('/admin/exams/subjects')->assertForbidden();
    $this->post("/admin/exams/terms/{$this->first->id}/publish")->assertForbidden();
});

it('rejects marks for students outside the section', function () {
    $other = makeStudent('Dipa', $this->s['g5b'], $this->s['year'], 1);
    $this->actingAs(schoolAdmin())->put('/admin/exams/marks', ['term' => $this->first->id, 'section' => $this->s['g5a']->id, 'subject' => $this->eng->id, 'marks' => [enrollmentOf($other)->id => ['theory' => 50]]])
        ->assertSessionHasErrors('marks');
    expect(Mark::count())->toBe(0);
});

it('denies accountants and editors', function () {
    $this->actingAs(accountant())->get('/admin/exams')->assertForbidden();
    $this->actingAs(editor())->get('/admin/exams/marks')->assertForbidden();
});

it('locks marks once a term is published and unlocks on unpublish', function () {
    $this->actingAs(schoolAdmin());
    $this->post("/admin/exams/terms/{$this->first->id}/publish", ['publish_anyway' => 1])->assertRedirect(); // no marks yet
    expect($this->first->fresh()->isPublished())->toBeTrue();

    $payload = ['term' => $this->first->id, 'section' => $this->s['g5a']->id, 'subject' => $this->eng->id, 'marks' => [enrollmentOf($this->asha)->id => ['theory' => 50]]];
    $this->put('/admin/exams/marks', $payload)->assertSessionHas('error');
    expect(Mark::count())->toBe(0);

    $this->delete("/admin/exams/terms/{$this->first->id}/publish")->assertRedirect();
    $this->put('/admin/exams/marks', $payload)->assertSessionHas('success');
    expect(Mark::count())->toBe(1);
});

it('calculates term results with GPA, NG and shared ranks', function () {
    giveMarks($this->first, $this->asha, $this->sci, 70, 24);   // 94% A+ 4.0
    giveMarks($this->first, $this->asha, $this->eng, 85);       // A 3.6
    giveMarks($this->first, $this->bimal, $this->sci, 70, 24);
    giveMarks($this->first, $this->bimal, $this->eng, 85);
    giveMarks($this->first, $this->chiran, $this->sci, 20, 25); // theory 26.7% < pass: NG
    giveMarks($this->first, $this->chiran, $this->eng, 0, absent: true);

    $data = app(ResultService::class)->forTerm($this->first, $this->s['g5a']);
    [$a, $b, $c] = $data['results']->all();

    // (4.0×4 + 3.6×5) / 9 = 3.777… → 3.78
    expect($a->gpa)->toBe(3.78)->and($a->grade->letter)->toBe('A+')->and($a->rank)->toBe(1)->and($a->complete)->toBeTrue()
        ->and($b->rank)->toBe(1)
        ->and($c->gpa)->toBeNull()->and($c->rank)->toBeNull()->and($c->subjects[$this->sci->id]['grade']->theoryGrade->letter)->toBe('NG')
        ->and($c->subjects[$this->eng->id]['absent'])->toBeTrue();
});

it('combines terms by weightage for the annual result', function () {
    foreach ([$this->asha, $this->bimal, $this->chiran] as $st) {
        giveMarks($this->first, $st, $this->sci, 75, 25);
        giveMarks($this->final, $st, $this->sci, 37.5, 12.5);
    }
    giveMarks($this->first, $this->asha, $this->eng, 100);
    giveMarks($this->final, $this->asha, $this->eng, 50);    // 0.4×100 + 0.6×50 = 70% B+

    $r = app(ResultService::class)->annual($this->s['year'], $this->s['g5a'])['results']->first();

    expect($r->subjects[$this->eng->id]['theory'])->toBe(70.0)->and($r->subjects[$this->eng->id]['grade']->finalGrade->letter)->toBe('B+')
        ->and($r->subjects[$this->sci->id]['grade']->percent)->toBe(70.0)->and($r->gpa)->toBe(3.2)->and($r->rank)->toBe(1);
});

it('shows results, prints marksheets in English and Nepali and exports CSV', function () {
    giveMarks($this->first, $this->asha, $this->sci, 70, 24);
    giveMarks($this->first, $this->asha, $this->eng, 85);
    $this->actingAs(schoolAdmin());
    $q = "term={$this->first->id}&section={$this->s['g5a']->id}";

    $this->get("/admin/exams/results?$q")->assertOk()->assertSee('Asha')->assertSee('3.78');
    $this->get("/admin/exams/results?term=annual&section={$this->s['g5a']->id}")->assertOk();

    $this->get("/admin/exams/results/marksheets?$q")->assertOk()->assertSee('Grade sheet')->assertSee('Asha')->assertSee('BS');
    $this->get('/admin/exams/results/marksheets/'.enrollmentOf($this->asha)->id."?term={$this->first->id}&lang=ne")
        ->assertOk()->assertSee('लब्धाङ्क पत्र')->assertSee('विज्ञान')->assertSee('३.७८')->assertDontSee('Bimal');

    $csv = $this->get("/admin/exams/results/export?$q")->assertOk()->streamedContent();
    expect($csv)->toContain('Science TH')->toContain('Asha')->toContain('3.78');
});

it('shows published results on the student profile', function () {
    $this->first->forceFill(['published_at' => now()])->save();
    $this->actingAs(schoolAdmin())->get("/admin/students/{$this->asha->id}")->assertOk()->assertSee('Exam results')->assertSee('First terminal');
});

it('hides exams when the module is off', function () {
    app(ModuleManager::class)->override($this->school, 'exams', false);
    $this->actingAs(schoolAdmin())->get('/admin/exams')->assertNotFound();
    $this->get("/admin/students/{$this->asha->id}")->assertOk()->assertDontSee('Exam results');
});

it('keeps exam data separate between schools', function () {
    $other = $this->makeSchool('other');
    $this->actAsSchool($other);
    expect(Subject::count())->toBe(0)->and(ExamTerm::count())->toBe(0);
    $this->actingAs(schoolAdmin())->get("/admin/exams/subjects/{$this->sci->id}/edit")->assertNotFound();
});

it('rejects a subject for another school\'s class without revealing that school\'s subject names', function () {
    $this->actAsSchool($this->makeSchool('everest'));
    $foreignClass = schoolStructure()['g5'];
    Subject::create(['school_class_id' => $foreignClass->id, 'name' => 'Maths', 'credit_hours' => 5, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $this->actAsSchool($this->school);

    $this->actingAs(schoolAdmin())
        ->post('/admin/exams/subjects', ['school_class_id' => $foreignClass->id, 'name' => 'Maths', 'credit_hours' => 5, 'theory_full_marks' => 100, 'theory_pass_marks' => 35])
        ->assertSessionHasErrors('school_class_id')
        ->assertSessionDoesntHaveErrors('name');

    expect(Subject::count())->toBe(2);
});

it('rejects an exam term for another school\'s year without revealing that school\'s term names', function () {
    $this->actAsSchool($this->makeSchool('everest'));
    $foreignYear = schoolStructure()['year'];
    ExamTerm::create(['academic_year_id' => $foreignYear->id, 'name' => 'Mid-term', 'weightage' => 20]);
    $this->actAsSchool($this->school);

    $this->actingAs(schoolAdmin())
        ->post('/admin/exams/terms', ['academic_year_id' => $foreignYear->id, 'name' => 'Mid-term', 'weightage' => 20])
        ->assertSessionHasErrors('academic_year_id')
        ->assertSessionDoesntHaveErrors('name');

    expect(ExamTerm::count())->toBe(2);
});

it('lets an assigned teacher enter marks from the app, but not for other subjects or published terms', function () {
    $user = teacher();
    $staff = StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active']);
    SubjectTeacher::create(['academic_year_id' => $this->s['year']->id, 'subject_id' => $this->sci->id, 'section_id' => $this->s['g5a']->id, 'staff_id' => $staff->id]);
    $child = makeStudent('Sitara', $this->s['g5a'], $this->s['year'], 40);
    $term = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'Unit test', 'weightage' => 0, 'sort_order' => 9]);
    Sanctum::actingAs($user, ['portal']);

    $this->getJson('/api/v1/portal/marks/options')->assertOk()->assertJsonCount(1, 'data.subjects')->assertJsonPath('data.subjects.0.subject_id', $this->sci->id);
    $q = ['term' => $term->id, 'section' => $this->s['g5a']->id, 'subject' => $this->sci->id];
    $this->getJson('/api/v1/portal/marks?'.http_build_query($q))->assertOk()->assertJson(fn ($j) => $j->where('data.students', fn ($st) => collect($st)->pluck('name')->contains($child->fullName()))->etc());

    $this->putJson('/api/v1/portal/marks', [...$q, 'marks' => [$child->currentEnrollment->id => ['theory' => 80]]])->assertJsonValidationErrors('marks.'.$child->currentEnrollment->id.'.theory'); // over 75
    $this->putJson('/api/v1/portal/marks', [...$q, 'marks' => [$child->currentEnrollment->id => ['theory' => 60, 'practical' => 20]]])->assertOk()->assertJsonPath('data.saved', 1);
    expect(Mark::where('enrollment_id', $child->currentEnrollment->id)->value('theory'))->toEqual(60);

    $this->putJson('/api/v1/portal/marks', [...$q, 'section' => $this->s['g5b']->id, 'marks' => []])->assertForbidden();
    $term->forceFill(['published_at' => now()])->save();
    $this->putJson('/api/v1/portal/marks', [...$q, 'marks' => [$child->currentEnrollment->id => ['theory' => 50]]])->assertJsonValidationErrors('marks');
});

it('opens the exams page for a school that has no current academic year yet', function () {
    $this->s['year']->update(['is_current' => false]);

    $this->actingAs(schoolAdmin())->get('/admin/exams')
        ->assertOk()
        ->assertSee('No current academic year');
});
