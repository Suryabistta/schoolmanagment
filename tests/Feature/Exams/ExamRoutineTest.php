<?php

use App\Models\ExamSchedule;
use App\Models\ExamTerm;
use App\Models\Guardian;
use App\Models\Subject;
use App\Support\NepaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 09:00:00');
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 3);
    $this->term = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'Second Terminal', 'weightage' => 30, 'sort_order' => 2]);
    $this->maths = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Mathematics', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $this->nepali = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Nepali', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
});

afterEach(fn () => Carbon::setTestNow());

function parentOf($student): Guardian
{
    $g = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '98'.random_int(10000000, 99999999)]);
    $g->forceFill(['app_pin' => Hash::make('246810')])->save();
    $student->guardians()->attach($g->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $student->school_id]);

    return $g;
}

it('saves the routine with AD or BS dates and rejects an end before the start', function () {
    $bs = NepaliDate::bs(Carbon::parse('2026-11-30'), 'Y-m-d');
    $this->actingAs(schoolAdmin())->put(route('admin.exams.routine.update', [$this->term, $this->s['g5']]), ['rows' => [
        $this->maths->id => ['date' => '2026-11-28', 'starts_at' => '10:00', 'ends_at' => '13:00', 'room' => 'Hall A'],
        $this->nepali->id => ['date_bs' => $bs, 'starts_at' => '10:00', 'ends_at' => '13:00'],
    ]])->assertRedirect()->assertSessionHasNoErrors();

    expect(ExamSchedule::where('subject_id', $this->nepali->id)->first()->exam_date->toDateString())->toBe('2026-11-30')
        ->and(ExamSchedule::count())->toBe(2);

    $this->actingAs(schoolAdmin())->put(route('admin.exams.routine.update', [$this->term, $this->s['g5']]), ['rows' => [
        $this->maths->id => ['date' => '2026-11-28', 'starts_at' => '13:00', 'ends_at' => '10:00'],
    ]])->assertSessionHasErrors("rows.{$this->maths->id}.ends_at");

    $this->actingAs(schoolAdmin())->get(route('admin.exams.routine.edit', ['term' => $this->term->id, 'class' => $this->s['g5']->id]))
        ->assertOk()->assertSee('Mathematics')->assertSee('Publish routine');
});

it('shows parents the routine, countdown and admit card only after publishing', function () {
    ExamSchedule::create(['exam_term_id' => $this->term->id, 'school_class_id' => $this->s['g5']->id, 'subject_id' => $this->maths->id,
        'exam_date' => '2026-11-28', 'starts_at' => '10:00', 'ends_at' => '13:00', 'room' => 'Hall A']);
    Sanctum::actingAs(parentOf($this->child), ['portal']);

    expect($this->getJson('/api/v1/portal/exams')->assertOk()->json('data'))->toBe([])
        ->and($this->getJson('/api/v1/portal/overview')->json('data.next_exam'))->toBeNull();

    $this->term->forceFill(['routine_published_at' => now()])->save();

    $exams = $this->getJson('/api/v1/portal/exams')->assertOk()->json('data');
    expect($exams)->toHaveCount(1)
        ->and($exams[0]['name'])->toBe('Second Terminal')
        ->and($exams[0]['papers'][0])->toMatchArray(['subject' => 'Mathematics', 'starts_at' => '10:00', 'room' => 'Hall A', 'day' => 'Saturday']);

    expect($this->getJson('/api/v1/portal/overview')->json('data.next_exam'))->toMatchArray(['subject' => 'Mathematics', 'days_left' => 5, 'term' => 'Second Terminal']);

    $pdf = $this->get($exams[0]['admit_card_url'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
});

it('prints a section\'s admit cards for the office', function () {
    makeStudent('Mina', $this->s['g5a'], $this->s['year'], 4);
    ExamSchedule::create(['exam_term_id' => $this->term->id, 'school_class_id' => $this->s['g5']->id, 'subject_id' => $this->maths->id,
        'exam_date' => '2026-11-28', 'starts_at' => '10:00', 'ends_at' => '13:00']);

    $res = $this->actingAs(schoolAdmin())->get(route('admin.exams.routine.admit-cards', [$this->term, $this->s['g5a']]))->assertOk();
    expect(substr($res->getContent(), 0, 4))->toBe('%PDF');

    $this->actingAs(teacher())->get(route('admin.exams.routine.edit'))->assertForbidden();
});

it('will not publish an empty routine', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.exams.routine.publish', $this->term))->assertStatus(422);
});
