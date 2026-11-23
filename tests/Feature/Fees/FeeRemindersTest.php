<?php

use App\Enums\Fees\InvoiceStatus;
use App\Models\Fees\FeeInvoice;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

it('reminds parents 3 days before and 7 days after the due date, once per stage', function () {
    Carbon::setTestNow('2026-11-23 09:00:00');
    $fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $fcm);
    $s = schoolStructure();
    $child = makeStudent('Sita', $s['g5a'], $s['year']);
    $base = ['student_id' => $child->id, 'enrollment_id' => $child->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'bs_year' => 2083, 'issued_on' => '2026-11-01', 'subtotal' => 300000, 'discount' => 0, 'amount' => 300000, 'fine' => 0];
    FeeInvoice::create([...$base, 'invoice_no' => 'A', 'bs_month' => 5, 'due_on' => '2026-11-26', 'paid' => 0, 'status' => InvoiceStatus::Unpaid]);   // due in 3 days
    FeeInvoice::create([...$base, 'invoice_no' => 'B', 'bs_month' => 6, 'due_on' => '2026-11-16', 'paid' => 100000, 'status' => InvoiceStatus::Partial]); // 7 days overdue
    FeeInvoice::create([...$base, 'invoice_no' => 'C', 'bs_month' => 7, 'due_on' => '2026-11-30', 'paid' => 0, 'status' => InvoiceStatus::Unpaid]);   // not today
    FeeInvoice::create([...$base, 'invoice_no' => 'D', 'bs_month' => 8, 'due_on' => '2026-11-26', 'paid' => 300000, 'status' => InvoiceStatus::Paid]); // paid

    $this->artisan('fees:send-reminders')->assertSuccessful();
    $this->artisan('fees:send-reminders')->assertSuccessful(); // second run: nothing new

    expect($fcm->sent)->toHaveCount(2)
        ->and(collect($fcm->sent)->pluck('topic')->unique()->all())->toBe([PushService::studentTopic($child)])
        ->and(collect($fcm->sent)->pluck('title')->sort()->values()->all())->toBe(['Fee due soon for Sita', 'Fee overdue for Sita'])
        ->and(collect($fcm->sent)->firstWhere('title', 'Fee overdue for Sita')['body'])->toContain('2,000.00');
});

it('backs up the database and keeps only the newest copies', function () {
    if (config('database.connections.'.config('database.default').'.database') === ':memory:') {
        $this->markTestSkipped('In-memory test database has no file to back up.');
    }
    $dir = storage_path('app/backups');
    @mkdir($dir, 0750, true);
    foreach (['db-20200101-000000.sqlite.gz', 'db-20200102-000000.sqlite.gz'] as $old) {
        touch($dir.'/'.$old);
    }
    $this->artisan('backup:database', ['--keep' => 1])->assertSuccessful();
    expect(glob($dir.'/db-2020*'))->toBe([]);
});
