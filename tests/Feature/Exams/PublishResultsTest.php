<?php

use App\Models\AuditLog;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\Subject;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1)->enrollments()->first();
    $this->bimal = makeStudent('Bimal', $this->s['g5a'], $this->s['year'], 2)->enrollments()->first();
    $this->chiran = makeStudent('Chiran', $this->s['g5a'], $this->s['year'], 3)->enrollments()->first();
    $this->dipa = makeStudent('Dipa', $this->s['g5b'], $this->s['year'], 1)->enrollments()->first();
    $this->sci = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Science', 'credit_hours' => 4, 'theory_full_marks' => 75, 'theory_pass_marks' => 26.25, 'practical_full_marks' => 25, 'practical_pass_marks' => 8.75, 'sort_order' => 1]);
    $this->eng = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'English', 'credit_hours' => 5, 'theory_full_marks' => 100, 'theory_pass_marks' => 35, 'sort_order' => 2]);
    $this->term = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'First terminal', 'weightage' => 100, 'sort_order' => 1]);
});

/** Section A is missing three marks: Bimal's Science practical, and Chiran's Science and English. Bimal was absent in English. */
function enterMostMarks(object $t): void
{
    $rows = [
        [$t->asha, $t->sci, 60, 20, false], [$t->asha, $t->eng, 70, null, false],
        [$t->bimal, $t->sci, 60, null, false], [$t->bimal, $t->eng, null, null, true],
        [$t->dipa, $t->sci, 50, 20, false], [$t->dipa, $t->eng, 50, null, false],
    ];
    foreach ($rows as [$enrollment, $subject, $theory, $practical, $absent]) {
        Mark::create(['exam_term_id' => $t->term->id, 'enrollment_id' => $enrollment->id, 'subject_id' => $subject->id, 'theory' => $theory, 'practical' => $practical, 'absent' => $absent]);
    }
}

it('lists missing marks per section and subject before publishing, not counting absent students', function () {
    enterMostMarks($this);

    $this->actingAs(schoolAdmin())->get(route('admin.exams.terms.review', $this->term))
        ->assertOk()
        ->assertSeeInOrder(['Grade 5 – A', 'Science', '2 of 3 students', 'Grade 5 – A', 'English', '1 of 3 students'])
        ->assertDontSee('Grade 5 – B')
        ->assertSee('Publish anyway');
});

it('refuses to publish while marks are missing unless the admin publishes anyway', function () {
    enterMostMarks($this);
    $this->actingAs(schoolAdmin());

    $this->post(route('admin.exams.terms.publish', $this->term))
        ->assertRedirect(route('admin.exams.terms.review', $this->term))
        ->assertSessionHas('error', fn ($m) => str_starts_with($m, '3 marks or elective choices are still missing.'));
    expect($this->term->fresh()->isPublished())->toBeFalse();

    $this->post(route('admin.exams.terms.publish', $this->term), ['publish_anyway' => 1])->assertSessionHas('success');
    expect($this->term->fresh()->isPublished())->toBeTrue()
        ->and(AuditLog::where('action', 'exam_term.published_with_missing')->sole()->changes)->toBe([
            'name' => 'First terminal',
            'missing_total' => 3,
            'missing' => ['Grade 5 – A · Science' => 2, 'Grade 5 – A · English' => 1],
        ]);
});

it('publishes straight away when every mark is in', function () {
    enterMostMarks($this);
    Mark::where('enrollment_id', $this->bimal->id)->where('subject_id', $this->sci->id)->update(['practical' => 15]);
    foreach ([$this->sci, $this->eng] as $subject) {
        Mark::create(['exam_term_id' => $this->term->id, 'enrollment_id' => $this->chiran->id, 'subject_id' => $subject->id, 'absent' => true]);
    }
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.exams.terms.review', $this->term))->assertOk()->assertSee('All marks are in')->assertDontSee('Publish anyway');
    $this->post(route('admin.exams.terms.publish', $this->term))->assertRedirect(route('admin.exams.terms.index', ['year' => $this->s['year']->id]));

    expect($this->term->fresh()->isPublished())->toBeTrue()
        ->and(AuditLog::where('action', 'exam_term.published')->sole()->changes)->toBe(['name' => 'First terminal']);
});

it('counts students without a required elective choice as missing', function () {
    Mark::query()->delete();
    $optional = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Optional Mathematics', 'kind' => 'elective', 'elective_group' => 'Optional I', 'elective_picks' => 1, 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);

    $this->actingAs(schoolAdmin())->get(route('admin.exams.terms.review', $this->term))
        ->assertOk()->assertSee('Missing elective choices')->assertSeeInOrder(['Grade 5 – A', 'Optional I', '3'])
        ->assertDontSee('Optional Mathematics'); // nobody takes it yet, so no marks are missing for it
});

it('shows the missing marks of a section on the results page', function () {
    enterMostMarks($this);

    $this->actingAs(schoolAdmin())->get(route('admin.exams.results.index', ['term' => $this->term->id, 'section' => $this->s['g5a']->id]))
        ->assertOk()->assertSee('Science: 2 of 3 students')->assertSee('2 missing')->assertSee('English: 1 of 3 students');
    $this->get(route('admin.exams.results.index', ['term' => $this->term->id, 'section' => $this->s['g5b']->id]))
        ->assertOk()->assertSee('All marks are in for Grade 5 – B.');
});

it('keeps the publishing check to admins', function () {
    $this->actingAs(teacher())->get(route('admin.exams.terms.review', $this->term))->assertForbidden();
});
