<?php

use App\Models\Certificate;
use App\Models\Guardian;
use App\Models\StaffMember;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1, [
        'date_of_birth' => '2015-05-15',
        'blood_group' => 'O+',
        'emis_no' => '270010001',
        'birth_registration_no' => 'BR-01-2072',
    ]);

    // Attach father and mother guardians
    $father = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9841000001']);
    $mother = Guardian::create(['name' => 'Sita Testkumar', 'phone' => '9841000002']);
    $this->asha->guardians()->attach($father->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => current_school()->id]);
    $this->asha->guardians()->attach($mother->id, ['relation' => 'mother', 'is_primary' => false, 'school_id' => current_school()->id]);
});

it('renders batch ID cards for a class and section', function () {
    $this->actingAs(schoolAdmin());

    $response = $this->get(route('admin.students.id-cards', [
        'year' => $this->s['year']->id,
        'class' => $this->s['g5']->id,
        'section' => $this->s['g5a']->id,
        'layout' => 'portrait',
    ]));

    $response->assertOk()
        ->assertSee('Asha')
        ->assertSee('STUDENT IDENTITY CARD')
        ->assertSee('O+')
        ->assertSee('2083 BS');
});

it('renders single student ID card', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.students.id-card', $this->asha))
        ->assertOk()
        ->assertSee('Asha')
        ->assertSee('Front Side')
        ->assertSee('Back Side')
        ->assertSee('O+');
});

it('issues and displays official Character Certificate with sequential number', function () {
    $this->actingAs(schoolAdmin());

    // Navigate to create form
    $this->get(route('admin.students.certificates.create', $this->asha))
        ->assertOk()
        ->assertSee('Character Certificate');

    // Store character certificate
    $response = $this->post(route('admin.students.certificates.store', $this->asha), [
        'type' => 'character',
        'academic_year_id' => $this->s['year']->id,
        'issued_on' => today()->format('Y-m-d'),
        'issued_on_bs' => '2083-08-05',
        'class_name' => 'Grade 10 (SEE)',
        'gpa' => '3.85 (A+)',
        'conduct' => 'Excellent',
        'remarks' => 'Outstanding academic achievement and leadership.',
    ]);

    $cert = Certificate::where('student_id', $this->asha->id)->first();
    expect($cert)->not->toBeNull()
        ->and($cert->certificate_no)->toBe('CC-2083-0001')
        ->and($cert->conduct)->toBe('Excellent')
        ->and($cert->gpa)->toBe('3.85 (A+)');

    $response->assertRedirect(route('admin.certificates.show', $cert));

    // Show printable certificate
    $this->get(route('admin.certificates.show', $cert))
        ->assertOk()
        ->assertSee('CHARACTER CERTIFICATE')
        ->assertSee('CC-2083-0001')
        ->assertSee('Ram Testkumar')
        ->assertSee('Sita Testkumar')
        ->assertSee('3.85 (A+)');
});

it('issues a Transfer Certificate', function () {
    $this->actingAs(schoolAdmin());

    $this->post(route('admin.students.certificates.store', $this->asha), [
        'type' => 'transfer',
        'academic_year_id' => $this->s['year']->id,
        'issued_on' => today()->format('Y-m-d'),
        'class_name' => 'Grade 5',
        'conduct' => 'Good',
        'reason_for_leaving' => 'Relocated to Pokhara with family',
    ]);

    $cert = Certificate::where('type', 'transfer')->first();
    expect($cert)->not->toBeNull()
        ->and($cert->certificate_no)->toBe('TC-2083-0001');

    $this->get(route('admin.certificates.show', $cert))
        ->assertOk()
        ->assertSee('TRANSFER CERTIFICATE')
        ->assertSee('Relocated to Pokhara with family');
});

it('restricts certificate creation and ID cards to users with manage-students', function () {
    $this->actingAs(teacher());

    $this->get(route('admin.students.id-cards'))->assertForbidden();
    $this->get(route('admin.students.id-card', $this->asha))->assertForbidden();
    $this->get(route('admin.students.certificates.create', $this->asha))->assertForbidden();

    $this->actingAs(editor());
    $this->get(route('admin.students.id-cards'))->assertForbidden();
});

it('renders faculty and staff ID cards with QR codes and department filter', function () {
    $this->actingAs(schoolAdmin());

    $staff1 = StaffMember::create([
        'name' => 'Narayan Pradhan',
        'designation' => 'Senior Mathematics Teacher',
        'department' => 'Mathematics',
        'phone' => '9851000001',
        'status' => 'active',
    ]);

    $staff2 = StaffMember::create([
        'name' => 'Sunita Rai',
        'designation' => 'Science Teacher',
        'department' => 'Science',
        'phone' => '9851000002',
        'status' => 'active',
    ]);

    // View all staff cards
    $response = $this->get(route('admin.staff.id-cards', ['layout' => 'portrait', 'side' => 'front']));
    $response->assertOk()
        ->assertSee('STAFF IDENTITY CARD')
        ->assertSee('Narayan Pradhan')
        ->assertSee('Senior Mathematics Teacher')
        ->assertSee('Sunita Rai')
        ->assertSee('<svg', false); // Confirms SVG QR code rendered

    // Filter by department
    $filtered = $this->get(route('admin.staff.id-cards', ['department' => 'Mathematics']));
    $filtered->assertOk()
        ->assertSee('Narayan Pradhan')
        ->assertDontSee('Sunita Rai');
});

it('prints a section\'s batch of ID cards without loading the section once per card', function () {
    makeStudent('Bimal', $this->s['g5a'], $this->s['year'], 2); // lazy loading is only caught when several cards load together

    $this->actingAs(schoolAdmin())
        ->get('/admin/students/id-cards?section='.$this->s['g5a']->id)
        ->assertOk()
        ->assertSee($this->asha->first_name);
});
