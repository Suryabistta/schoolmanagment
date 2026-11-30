<?php

use App\Models\SchoolDomain;
use App\Services\SchoolManagement\StudentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/*
| Photo and PDF links for the app are signed on the host the app called (the API answers on every host
| of the school without redirecting). An app still pointed at the subdomain after the school moved to
| its own domain gets links on the subdomain, which the website redirects to the primary domain.
*/

beforeEach(function () {
    Storage::fake('local');
    $s = schoolStructure();
    $this->student = app(StudentService::class)->create(
        ['first_name' => 'Asha', 'last_name' => 'Testkumar', 'gender' => 'female', 'admitted_on' => '2026-04-20', 'status' => 'active'],
        [],
        ['academic_year_id' => $s['year']->id, 'section_id' => $s['g5a']->id],
        UploadedFile::fake()->image('asha.jpg', 300, 400),
    );
    $this->photoLink = $this->student->signedPhotoUrl(); // made on http://test.localhost
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'test-school.edu.np', 'verified_at' => now(), 'is_primary' => true]);
    $this->onPrimaryDomain = str_replace('//test.localhost/', '//test-school.edu.np/', $this->photoLink);
});

it('opens a link made on the subdomain after the redirect to the primary domain', function () {
    $this->get($this->photoLink)->assertMovedPermanently()->assertRedirect($this->onPrimaryDomain);

    $this->get($this->onPrimaryDomain)->assertOk()->assertHeader('Content-Type', 'image/webp');
});

it('still refuses an edited, unsigned or expired link on the primary domain', function () {
    $this->get($this->onPrimaryDomain.'0')->assertForbidden();
    $this->get('http://test-school.edu.np/media/student-photo/'.$this->student->id)->assertForbidden();

    $this->travel(2)->hours();
    $this->get($this->onPrimaryDomain)->assertForbidden();
});

it('does not accept a link signed for another school\'s host', function () {
    $this->makeSchool('everest');
    URL::forceRootUrl('http://everest.localhost');
    $signedForEverest = URL::temporarySignedRoute('media.student-photo', now()->addHour(), ['student' => $this->student->id]);

    $this->get(str_replace('//everest.localhost/', '//test-school.edu.np/', $signedForEverest))->assertForbidden();
});

it('refuses an unsigned link with the same 403 whether or not the record it names exists', function (string $missing) {
    $existing = $this->get('http://test-school.edu.np/media/student-photo/'.$this->student->id)->assertForbidden();

    $this->get('http://test-school.edu.np'.$missing)->assertForbidden()->assertContent($existing->getContent());
})->with([
    'student photo' => '/media/student-photo/999999',
    'message photo' => '/media/message-photo/999999',
    'homework file' => '/media/homework/999999',
    'receipt' => '/documents/receipt/999999',
    'report card' => '/documents/report-card/999999/999999',
    'payslip' => '/documents/payslip/999999',
    'admit card' => '/documents/admit-card/999999/999999',
]);
