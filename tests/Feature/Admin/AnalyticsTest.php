<?php

use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Services\Analytics\SchoolAnalytics;

it('shows school analytics to admins only, with live numbers', function () {
    $s = schoolStructure();
    $child = makeStudent('Sita', $s['g5a'], $s['year']);
    $subject = Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Maths', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $term = ExamTerm::create(['academic_year_id' => $s['year']->id, 'name' => 'First Terminal', 'weightage' => 100, 'sort_order' => 1]);
    $term->forceFill(['published_at' => now()])->save();
    Mark::create(['exam_term_id' => $term->id, 'enrollment_id' => $child->currentEnrollment->id, 'subject_id' => $subject->id, 'theory' => 85]);
    StudentAttendance::create(['enrollment_id' => $child->currentEnrollment->id, 'section_id' => $s['g5a']->id, 'academic_year_id' => $s['year']->id, 'date' => today(), 'status' => 'present']);

    $this->actingAs(schoolAdmin())->get(route('admin.analytics'))
        ->assertOk()
        ->assertSee('Active students')
        ->assertSee('Attendance, last 30 days')
        ->assertSee('Students by class')
        ->assertSee('Grades, First Terminal')
        ->assertSee('x-data="chart(', false);

    $this->actingAs(schoolAdmin())->get(route('admin.dashboard'))->assertOk()->assertSee('See all analytics');
    $this->actingAs(schoolAdmin())->get(route('admin.analytics', ['class' => $s['g5']->id, 'days' => 90]))->assertOk()
        ->assertSee('Attendance, last 90 days')->assertSee('Students who need attention');
    $this->actingAs(teacher())->get(route('admin.analytics'))->assertForbidden();
    $this->actingAs(teacher())->get(route('admin.dashboard'))->assertOk()->assertDontSee('See all analytics');
});

it('shows platform analytics on the console overview', function () {
    $this->actAsConsole();
    $this->actingAs(platformOwner())->get('/')->assertOk()->assertSee('Module usage')->assertSee('Revenue collected');
});

it('flags students with low attendance as at risk', function () {
    $s = schoolStructure();
    $child = makeStudent('Ramesh', $s['g5a'], $s['year']);
    foreach (range(1, 6) as $i) {
        StudentAttendance::create(['enrollment_id' => $child->currentEnrollment->id, 'section_id' => $s['g5a']->id, 'academic_year_id' => $s['year']->id,
            'date' => today()->subDays($i), 'status' => $i <= 4 ? 'absent' : 'present']);
    }
    $atRisk = app(SchoolAnalytics::class)->filter(30, null)->atRisk();
    expect($atRisk)->toHaveCount(1)->and($atRisk[0]['name'])->toBe($child->fullName())->and($atRisk[0]['attendance'])->toBe(33.3);
});
