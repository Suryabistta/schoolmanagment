<?php

use App\Enums\InquiryStatus;
use App\Models\AdmissionInquiry;
use App\Models\AuditLog;
use App\Models\ContactInquiry;
use App\Tenancy\CurrentSchool;

function makeInquiry(array $attrs = []): AdmissionInquiry
{
    static $n = 0;
    $n++;

    return AdmissionInquiry::create([
        'reference' => sprintf('ADM-2083-%04d', $n), 'sequence' => $n, 'bs_year' => 2083,
        'guardian_name' => 'Parent '.$n, 'student_name' => 'Child '.$n, 'phone' => '9841234567',
        'applying_grade' => 'Grade 5', ...$attrs,
    ]);
}

it('lists open inquiries by default, with status tabs and search', function () {
    makeInquiry(['guardian_name' => 'Open Parent']);
    makeInquiry(['guardian_name' => 'Closed Parent', 'status' => InquiryStatus::Closed]);
    $this->actingAs(editor());

    $this->get('/admin/admission-inquiries')->assertOk()->assertSee('Open Parent')->assertDontSee('Closed Parent');
    $this->get('/admin/admission-inquiries?status=closed')->assertSee('Closed Parent')->assertDontSee('Open Parent');
    $this->get('/admin/admission-inquiries?status=all&q=closed')->assertSee('Closed Parent')->assertDontSee('Open Parent');
});

it('updates status and notes, recording who handled it', function () {
    $inquiry = makeInquiry();
    $this->actingAs($editor = editor());

    $this->put("/admin/admission-inquiries/{$inquiry->reference}", ['status' => 'contacted', 'admin_notes' => 'Called; visiting Sunday.'])
        ->assertSessionHas('success');

    $inquiry->refresh();
    expect($inquiry->status)->toBe(InquiryStatus::Contacted)
        ->and($inquiry->handled_by)->toBe($editor->id)
        ->and(AuditLog::where('action', 'admission_inquiry.updated')->exists())->toBeTrue();
});

it('lets only school admins delete and export', function () {
    $inquiry = makeInquiry();

    $this->actingAs(editor());
    $this->delete("/admin/admission-inquiries/{$inquiry->reference}")->assertForbidden();
    $this->get('/admin/admission-inquiries/export')->assertForbidden();

    $this->actingAs(schoolAdmin());
    $this->get('/admin/admission-inquiries/export')->assertOk()->assertDownload();
    $this->delete("/admin/admission-inquiries/{$inquiry->reference}")->assertRedirect('/admin/admission-inquiries');
    expect(AdmissionInquiry::count())->toBe(0);
});

it('exports CSV safely (UTF-8, formula injection neutralised)', function () {
    makeInquiry(['guardian_name' => '=HYPERLINK("http://evil")', 'student_name' => 'सीता थापा']);

    $csv = $this->actingAs(schoolAdmin())->get('/admin/admission-inquiries/export')->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain("'=HYPERLINK")
        ->toContain('सीता थापा');
});

it('cannot open another school\'s inquiry', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => makeInquiry(['reference' => 'ADM-2083-9999', 'sequence' => 9999]));
    app(CurrentSchool::class)->set($this->school);
    $this->actingAs(schoolAdmin());

    $this->get('/admin/admission-inquiries/ADM-2083-9999')->assertNotFound();
    $this->put('/admin/admission-inquiries/ADM-2083-9999', ['status' => 'closed'])->assertNotFound();
    $this->delete('/admin/admission-inquiries/ADM-2083-9999')->assertNotFound();
});

it('shows new counts on the dashboard and in the sidebar', function () {
    makeInquiry();
    makeInquiry();
    ContactInquiry::create(['reference' => 'MSG-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'A question']);

    $this->actingAs(editor())->get('/admin')->assertOk()
        ->assertSee('New admission inquiries')->assertSee('2 new', false)->assertSee('MSG-2083-0001');
});

it('flags inquiries whose notification email was not sent', function () {
    $inquiry = makeInquiry();

    $this->actingAs(editor())->get("/admin/admission-inquiries/{$inquiry->reference}")
        ->assertSee('notification email for this admission inquiry was not sent');
});
