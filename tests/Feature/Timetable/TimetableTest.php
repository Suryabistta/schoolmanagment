<?php

use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->teacherStaff = StaffMember::create([
        'name' => 'Bikram Adhikari',
        'designation' => 'Secondary Science Teacher',
        'department' => 'Science',
        'status' => 'active',
    ]);

    $this->subject = Subject::create([
        'school_class_id' => $this->s['g5']->id,
        'name' => 'Science & Technology',
        'code' => 'SCI-5',
        'credit_hours' => 4,
        'theory_full_marks' => 75,
        'theory_pass_marks' => 30,
        'practical_full_marks' => 25,
        'practical_pass_marks' => 10,
    ]);
});

it('blocks access when timetable module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'timetable', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.timetable.index'))->assertNotFound();
});

it('renders class routine index for school admin and teachers', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.timetable.index'))
        ->assertOk()
        ->assertSee('Class Routine & Timetable')
        ->assertSee('Sunday')
        ->assertSee('Friday')
        ->assertSee('Period 1')
        ->assertSee('Tiffin / Lunch Break');
});

it('allows school admin to view and edit section routine', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.timetable.edit', [
        'section' => $this->s['g5a']->id,
        'academic_year_id' => $this->s['year']->id,
    ]))
        ->assertOk()
        ->assertSee('Edit Routine')
        ->assertSee('Science & Technology')
        ->assertSee('Bikram Adhikari');
});

it('saves weekly routine for a section', function () {
    $this->actingAs(schoolAdmin());

    $response = $this->put(route('admin.timetable.update', $this->s['g5a']), [
        'academic_year_id' => $this->s['year']->id,
        'slots' => [
            '1_1' => [
                'day_of_week' => 1, // Sunday
                'period_number' => 1,
                'subject_id' => $this->subject->id,
                'staff_id' => $this->teacherStaff->id,
                'starts_at' => '10:00',
                'ends_at' => '10:45',
                'room_no' => 'Room 201',
            ],
            '1_2' => [
                'day_of_week' => 1,
                'period_number' => 2,
                'subject_id' => $this->subject->id,
                'staff_id' => $this->teacherStaff->id,
                'starts_at' => '10:45',
                'ends_at' => '11:30',
                'room_no' => 'Room 201',
            ],
        ],
    ]);

    $response->assertRedirect(route('admin.timetable.index', [
        'section_id' => $this->s['g5a']->id,
        'academic_year_id' => $this->s['year']->id,
    ]));

    expect(TimetableSlot::where('section_id', $this->s['g5a']->id)->count())->toBe(2);
    $slot = TimetableSlot::where('section_id', $this->s['g5a']->id)->first();
    expect($slot->subject_id)->toBe($this->subject->id)
        ->and($slot->staff_id)->toBe($this->teacherStaff->id)
        ->and($slot->room_no)->toBe('Room 201');
});

it('rejects a routine that uses another school\'s year, subject or teacher', function (string $field, string $foreignKey) {
    $this->actAsSchool($this->makeSchool('everest'));
    $os = schoolStructure();
    $foreign = [
        'year' => $os['year']->id,
        'subject' => Subject::create(['school_class_id' => $os['g5']->id, 'name' => 'Foreign Science', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35])->id,
        'staff' => StaffMember::create(['name' => 'Foreign Teacher', 'status' => 'active'])->id,
    ];
    $this->actAsSchool($this->school);
    $payload = [
        'academic_year_id' => $this->s['year']->id,
        'slots' => ['1_1' => [
            'day_of_week' => 1, 'period_number' => 1, 'subject_id' => $this->subject->id, 'staff_id' => $this->teacherStaff->id,
            'starts_at' => '10:00', 'ends_at' => '10:45',
        ]],
    ];
    data_set($payload, $field, $foreign[$foreignKey]);

    $this->actingAs(schoolAdmin())
        ->put(route('admin.timetable.update', $this->s['g5a']), $payload)
        ->assertSessionHasErrors($field);

    expect(TimetableSlot::withoutGlobalScopes()->count())->toBe(0);
})->with([
    'year' => ['academic_year_id', 'year'],
    'subject' => ['slots.1_1.subject_id', 'subject'],
    'teacher' => ['slots.1_1.staff_id', 'staff'],
]);

it('prevents teacher scheduling clashes across sections on the same day and period', function () {
    $this->actingAs(schoolAdmin());

    // 1. Assign Bikram Adhikari to Grade 5 Section A on Sunday Period 1
    TimetableSlot::create([
        'school_id' => current_school()->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'staff_id' => $this->teacherStaff->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'starts_at' => '10:00',
        'ends_at' => '10:45',
        'room_no' => 'Room 201',
    ]);

    // 2. Now attempt to assign the SAME teacher to Grade 5 Section B on Sunday Period 1
    $response = $this->put(route('admin.timetable.update', $this->s['g5b']), [
        'academic_year_id' => $this->s['year']->id,
        'slots' => [
            '1_1' => [
                'day_of_week' => 1,
                'period_number' => 1,
                'subject_id' => $this->subject->id,
                'staff_id' => $this->teacherStaff->id, // CLASH!
                'starts_at' => '10:00',
                'ends_at' => '10:45',
                'room_no' => 'Room 202',
            ],
        ],
    ]);

    $response->assertSessionHasErrors(['slots.1_1.staff_id']);
});

it('renders teacher schedule with assigned classes and free periods', function () {
    $this->actingAs(schoolAdmin());

    TimetableSlot::create([
        'school_id' => current_school()->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'staff_id' => $this->teacherStaff->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'starts_at' => '10:00',
        'ends_at' => '10:45',
        'room_no' => 'Room 201',
    ]);

    $this->get(route('admin.timetable.teacher', [
        'staff_id' => $this->teacherStaff->id,
        'academic_year_id' => $this->s['year']->id,
    ]))
        ->assertOk()
        ->assertSee('Bikram Adhikari')
        ->assertSee('Science & Technology')
        ->assertSee('Free Period');
});

it('renders printable routine sheets for section and teacher', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.timetable.print', [
        'type' => 'section',
        'section_id' => $this->s['g5a']->id,
        'academic_year_id' => $this->s['year']->id,
    ]))
        ->assertOk()
        ->assertSee('WEEKLY CLASS ROUTINE')
        ->assertSee('Class Teacher')
        ->assertSee('Principal / Headmaster');

    $this->get(route('admin.timetable.print', [
        'type' => 'teacher',
        'staff_id' => $this->teacherStaff->id,
        'academic_year_id' => $this->s['year']->id,
    ]))
        ->assertOk()
        ->assertSee('TEACHER TIMETABLE')
        ->assertSee('Bikram Adhikari');
});

it('widens teacher accessible sections in roster via timetable assignments', function () {
    $teacherUser = teacher();
    $this->teacherStaff->update(['user_id' => $teacherUser->id]);

    TimetableSlot::create([
        'school_id' => current_school()->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'staff_id' => $this->teacherStaff->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'starts_at' => '10:00',
        'ends_at' => '10:45',
        'room_no' => 'Room 201',
    ]);

    $roster = app(Roster::class);
    $sections = $roster->sectionsFor($teacherUser, $this->s['year']);

    expect($sections->pluck('id'))->toContain($this->s['g5a']->id);
});

it('exposes class timetable via mobile API', function () {
    TimetableSlot::create([
        'school_id' => current_school()->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'subject_id' => $this->subject->id,
        'staff_id' => $this->teacherStaff->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'starts_at' => '10:00',
        'ends_at' => '10:45',
        'room_no' => 'Room 201',
    ]);

    $this->getJson(route('api.timetable.index'))->assertUnauthorized(); // signed-in only
    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $response = $this->getJson(route('api.timetable.index', [
        'section_id' => $this->s['g5a']->id,
    ]));

    $response->assertOk()
        ->assertJsonPath('data.0.day_of_week', 1)
        ->assertJsonPath('data.0.period_number', 1)
        ->assertJsonPath('data.0.subject', 'Science & Technology')
        ->assertJsonPath('data.0.teacher', 'Bikram Adhikari')
        ->assertJsonPath('data.0.room_no', 'Room 201');
});

it('gives a teacher their own week across classes in the app, and only to staff', function () {
    $user = teacher();
    $me = StaffMember::create(['name' => 'Gita Karki', 'user_id' => $user->id, 'status' => 'active']);
    $other = StaffMember::create(['name' => 'Hari', 'status' => 'active']);
    $slot = fn ($staff, $section, $day, $period) => TimetableSlot::create([
        'school_id' => current_school()->id, 'academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s[$section]->id, 'staff_id' => $staff->id, 'day_of_week' => $day, 'period_number' => $period,
        'type' => 'class', 'starts_at' => '10:00', 'ends_at' => '10:45',
    ]);
    $slot($me, 'g5b', 3, 2);
    $slot($me, 'g5a', 1, 1);
    $slot($other, 'g5a', 1, 2);
    Sanctum::actingAs($user, ['portal']);

    $rows = $this->getJson('/api/v1/timetable?mine=1')->assertOk()->json('data');
    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toMatchArray(['day_of_week' => 1, 'section' => $this->s['g5a']->name, 'class' => $this->s['g5']->name])
        ->and($rows[1]['day_of_week'])->toBe(3);

    $student = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    Sanctum::actingAs($student, ['portal']);
    $this->getJson('/api/v1/timetable?mine=1')->assertForbidden();
});
