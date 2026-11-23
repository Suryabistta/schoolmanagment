<?php

use App\Models\Guardian;
use App\Models\StaffMember;
use Illuminate\Http\UploadedFile;

function peopleCsv(array $rows): UploadedFile
{
    $text = implode("\n", array_map(fn ($r) => implode(',', $r), $rows))."\n";

    return UploadedFile::fake()->createWithContent('import.csv', $text);
}

it('imports staff, linking a login by email, and rejects the whole file on any bad row', function () {
    $teacherLogin = teacher(['email' => 'gita@test.np']);
    $admin = schoolAdmin();
    $header = ['name', 'designation', 'phone', 'joined_on_bs', 'status', 'login_email'];

    $this->actingAs($admin)->post(route('admin.staff.import.store'), ['file' => peopleCsv([$header,
        ['Gita Sharma', 'Teacher', '9841000000', '2080-04-01', 'active', 'gita@test.np'],
        ['Bad Phone', 'Peon', '12345', '', 'active', ''],
    ])])->assertSessionHas('import_errors');
    expect(StaffMember::count())->toBe(0);

    $this->actingAs($admin)->post(route('admin.staff.import.store'), ['file' => peopleCsv([$header,
        ['Gita Sharma', 'Teacher', '9841000000', '2080-04-01', 'active', 'gita@test.np'],
        ['Hari Thapa', 'Driver', '', '', '', ''],
    ])])->assertRedirect(route('admin.staff.index'));

    expect(StaffMember::count())->toBe(2)
        ->and(StaffMember::where('name', 'Gita Sharma')->value('user_id'))->toBe($teacherLogin->id);
});

it('links guardians to students by admission number and can hand out app PINs', function () {
    $s = schoolStructure();
    $sita = makeStudent('Sita', $s['g5a'], $s['year']);
    $hari = makeStudent('Hari', $s['g5b'], $s['year']);
    $header = ['admission_no', 'guardian_name', 'relation', 'phone', 'is_primary'];

    $response = $this->actingAs(schoolAdmin())->post(route('admin.guardians.import.store'), ['give_app_access' => '1', 'file' => peopleCsv([$header,
        [$sita->admission_no, 'Ram Sharma', 'father', '9801234567', 'yes'],
        [$hari->admission_no, 'Ram Sharma', 'father', '9801234567', 'yes'], // sibling: same parent
    ])]);

    $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect(Guardian::count())->toBe(1)
        ->and(Guardian::first()->students()->count())->toBe(2)
        ->and(Guardian::first()->hasAppAccess())->toBeTrue()
        ->and($response->streamedContent())->toContain('9801234567');
});
