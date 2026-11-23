<?php

use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeStructure;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\TimetableSlot;

it('copies fee amounts and the timetable into a new year without overwriting', function () {
    $s = schoolStructure();
    $head = FeeHead::create(['name' => 'Tuition', 'frequency' => 'monthly']);
    FeeStructure::create(['academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'fee_head_id' => $head->id, 'amount' => 250000]);
    $subject = Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Maths', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    TimetableSlot::create(['academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id, 'day_of_week' => 1, 'period_number' => 1, 'starts_at' => '10:00', 'ends_at' => '10:45']);

    $this->actingAs(schoolAdmin())->post(route('admin.academic-years.copy', $s['next']), ['from' => $s['year']->id, 'fees' => '1', 'timetable' => '1'])
        ->assertSessionHas('success');
    $this->actingAs(schoolAdmin())->post(route('admin.academic-years.copy', $s['next']), ['from' => $s['year']->id, 'fees' => '1', 'timetable' => '1']);

    expect(FeeStructure::where('academic_year_id', $s['next']->id)->count())->toBe(1)
        ->and(TimetableSlot::where('academic_year_id', $s['next']->id)->count())->toBe(1);
});

it('reports and exports staff attendance for a month', function () {
    $staff = StaffMember::create(['name' => 'Gita', 'status' => 'active']);
    StaffAttendance::create(['staff_id' => $staff->id, 'date' => today(), 'status' => 'absent']);

    $this->actingAs(schoolAdmin())->get(route('admin.attendance.staff.report'))->assertOk()->assertSee('Gita');
    $csv = $this->actingAs(schoolAdmin())->get(route('admin.attendance.staff.report', ['export' => 1]))->assertOk()->streamedContent();
    expect($csv)->toContain('Gita');
});
