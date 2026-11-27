<?php

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Http\Controllers\Admin\Fees\FeeInvoiceController;
use App\Jobs\GenerateFeeInvoices;
use App\Models\AcademicYear;
use App\Models\BedAllocation;
use App\Models\Enrollment;
use App\Models\Fees\FeeDiscount;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeInvoiceRun;
use App\Models\Fees\FeeStructure;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Models\PickupPoint;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Services\Fees\InvoiceGenerator;
use App\Services\ModuleManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

// 27 Nov 2026 is 11 Mangsir 2083. Kartik 2083 runs 18 Oct – 16 Nov 2026, Mangsir 17 Nov – 15 Dec 2026.
beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** Grade 5 with a Rs 2,000 monthly tuition fee, and Asha in Grade 5 A. @return array{0: Student, 1: AcademicYear, 2: Section} */
function tuitionClass(): array
{
    $s = schoolStructure();
    $tuition = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true, 'sort_order' => 1]);
    FeeStructure::create(['academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'fee_head_id' => $tuition->id, 'amount' => 200000]);

    return [makeStudent('Asha', $s['g5a'], $s['year'], 1), $s['year'], $s['g5a']];
}

/** A bus stop with this monthly fare (rupees). */
function busStopWithFare(string $fare): PickupPoint
{
    $vehicle = Vehicle::create(['bus_no' => 'Ba 2 Kha '.random_int(1000, 9999), 'capacity' => 30, 'driver_name' => 'Hari', 'driver_phone' => '9841000001', 'status' => 'active']);
    $route = TransportRoute::create(['name' => 'Kalanki route', 'vehicle_id' => $vehicle->id, 'start_point' => 'Kalanki', 'end_point' => 'School']);

    return PickupPoint::create(['transport_route_id' => $route->id, 'stop_name' => 'Kalanki Chowk', 'monthly_fare' => $fare]);
}

/** Bus assignment made on $assignedOn; a discontinued one was ended (last updated) on $endedOn. */
function busAssignment(Student $student, PickupPoint $stop, AcademicYear $year, string $assignedOn, ?string $endedOn = null): StudentTransport
{
    $assignment = StudentTransport::create([
        'student_id' => $student->id, 'pickup_point_id' => $stop->id, 'transport_route_id' => $stop->transport_route_id,
        'academic_year_id' => $year->id, 'status' => $endedOn ? 'discontinued' : 'active',
    ]);
    DB::table('student_transports')->where('id', $assignment->id)->update(['created_at' => $assignedOn.' 09:00:00', 'updated_at' => ($endedOn ?? $assignedOn).' 09:00:00']);

    return $assignment;
}

function hostelBed(Student $student, string $fee, string $allocatedOn, ?string $vacatedOn = null): BedAllocation
{
    $building = HostelBuilding::create(['name' => 'Girls hostel', 'type' => 'girls', 'warden_name' => 'Maya', 'warden_phone' => '9841777777']);
    $room = HostelRoom::create(['hostel_building_id' => $building->id, 'room_no' => '101', 'room_type' => 'double', 'total_beds' => 2, 'monthly_fee' => $fee]);

    return BedAllocation::create([
        'hostel_room_id' => $room->id, 'student_id' => $student->id, 'bed_no' => 'A',
        'allocated_at' => $allocatedOn, 'vacated_at' => $vacatedOn, 'status' => $vacatedOn ? 'vacated' : 'allocated',
    ]);
}

function generateBsMonth(AcademicYear $year, int $bsMonth): TestResponse
{
    return test()->actingAs(schoolAdmin())->post('/admin/fees/invoices/generate', [
        'academic_year_id' => $year->id, 'bs_year' => 2083, 'bs_month' => $bsMonth, 'due_day' => 15,
    ]);
}

/** @return array<string, int> line description => amount on the student's invoice for that month */
function billedLines(Student $student, int $bsMonth): array
{
    return FeeInvoice::monthly()->where('student_id', $student->id)->where('bs_month', $bsMonth)->sole()
        ->items()->pluck('amount', 'description')->all();
}

it('bills the bus fare and the hostel room fee with the class fees of the month', function () {
    [$asha, $year] = tuitionClass();
    busAssignment($asha, busStopWithFare('1500.00'), $year, '2026-11-20');
    hostelBed($asha, '5000.00', '2026-11-25');

    generateBsMonth($year, 8)->assertRedirect()->assertSessionHas('success', 'Mangsir 2083: 1 invoices created, 0 updated with new lines, 0 skipped (already billed or nothing to bill).');

    expect(billedLines($asha, 8))->toBe(['Tuition' => 200000, 'Transport' => 150000, 'Hostel' => 500000])
        ->and(FeeInvoice::sole()->amount)->toBe(850000)
        ->and(FeeHead::whereIn('name', ['Transport', 'Hostel'])->orderBy('name')->pluck('frequency', 'name')->all())
        ->toBe(['Hostel' => FeeFrequency::Monthly, 'Transport' => FeeFrequency::Monthly]);
});

it('charges the month a bus or bed ended in, and nothing after it', function () {
    [$asha, $year] = tuitionClass();
    busAssignment($asha, busStopWithFare('1500.00'), $year, '2026-10-01', endedOn: '2026-11-10');
    hostelBed($asha, '5000.00', '2026-10-01', vacatedOn: '2026-11-16');

    generateBsMonth($year, 7);
    generateBsMonth($year, 8);

    expect(billedLines($asha, 7))->toBe(['Tuition' => 200000, 'Transport' => 150000, 'Hostel' => 500000])
        ->and(billedLines($asha, 8))->toBe(['Tuition' => 200000]);
});

it('does not bill a bus assigned after the month ended', function () {
    [$asha, $year] = tuitionClass();
    busAssignment($asha, busStopWithFare('1500.00'), $year, '2026-11-20');

    generateBsMonth($year, 7);

    expect(billedLines($asha, 7))->toBe(['Tuition' => 200000]);
});

it('adds only the missing lines to an existing invoice when the month is generated again', function () {
    [$asha, $year] = tuitionClass();
    generateBsMonth($year, 8);
    $invoice = FeeInvoice::sole();
    $this->actingAs(accountant())->post("/admin/fees/collect/{$asha->id}", ['amount' => '2000', 'method' => 'cash', 'paid_on' => '2026-11-27']);
    busAssignment($asha, busStopWithFare('1500.00'), $year, '2026-11-26');

    generateBsMonth($year, 8)->assertSessionHas('success', 'Mangsir 2083: 0 invoices created, 1 updated with new lines, 0 skipped (already billed or nothing to bill).');
    generateBsMonth($year, 8)->assertSessionHas('success', 'Mangsir 2083: 0 invoices created, 0 updated with new lines, 1 skipped (already billed or nothing to bill).');

    $invoice->refresh();
    expect(FeeInvoice::count())->toBe(1)
        ->and(billedLines($asha, 8))->toBe(['Tuition' => 200000, 'Transport' => 150000])
        ->and($invoice->amount)->toBe(350000)
        ->and($invoice->paid)->toBe(200000)
        ->and($invoice->status)->toBe(InvoiceStatus::Partial);
});

it('does not bill transport while the school has switched the Transport head off', function () {
    [$asha, $year] = tuitionClass();
    FeeHead::create(['name' => 'Transport', 'frequency' => FeeFrequency::Monthly, 'is_active' => false]);
    busAssignment($asha, busStopWithFare('1500.00'), $year, '2026-11-20');

    generateBsMonth($year, 8);

    expect(billedLines($asha, 8))->toBe(['Tuition' => 200000]);
});

it('takes whole-invoice discounts off class fees only, and a transport discount off the fare', function () {
    [$asha, $year] = tuitionClass();
    $transport = FeeHead::create(['name' => 'Transport', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeDiscount::create(['student_id' => $asha->id, 'academic_year_id' => $year->id, 'fee_head_id' => null, 'kind' => 'scholarship', 'type' => 'percent', 'value' => 50]);
    FeeDiscount::create(['student_id' => $asha->id, 'academic_year_id' => $year->id, 'fee_head_id' => $transport->id, 'kind' => 'discount', 'type' => 'fixed', 'value' => 50000]);
    busAssignment($asha, busStopWithFare('1500.00'), $year, '2026-11-20');

    generateBsMonth($year, 8);

    expect(FeeInvoice::sole()->items()->pluck('discount', 'description')->all())->toBe(['Tuition' => 100000, 'Transport' => 50000]);
});

it('queues a large generation and shows its progress until it is done', function () {
    Queue::fake();
    [, $year, $section] = tuitionClass();
    for ($i = 1; $i <= FeeInvoiceController::INLINE_LIMIT; $i++) {
        $student = Student::create(['admission_no' => "BULK-{$i}", 'first_name' => "Student{$i}", 'last_name' => 'Test', 'gender' => Gender::Female, 'status' => StudentStatus::Active, 'admitted_on' => '2026-04-20']);
        Enrollment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'school_class_id' => $section->school_class_id, 'section_id' => $section->id]);
    }

    $response = generateBsMonth($year, 8);

    $run = FeeInvoiceRun::sole();
    $response->assertRedirect(route('admin.fees.invoices.runs.show', $run));
    Queue::assertPushed(GenerateFeeInvoices::class, fn (GenerateFeeInvoices $job) => $job->runId === $run->id);
    expect(FeeInvoice::count())->toBe(0);
    $this->get(route('admin.fees.invoices.runs.show', $run))->assertOk()->assertSee('Waiting to start (301 students)');

    expect(runAsWorker(new GenerateFeeInvoices($this->school->id, $run->id)))->toBeNull();

    expect($run->fresh())->status->toBe(FeeInvoiceRun::COMPLETED)->processed->toBe(301)->created_count->toBe(301)
        ->and(FeeInvoice::count())->toBe(301);
    $this->get(route('admin.fees.invoices.runs.show', $run))->assertOk()->assertSee('Done');
});

it('continues an unfinished run after the last student done, without billing anyone twice', function () {
    [, $year, $section] = tuitionClass();
    for ($i = 1; $i <= InvoiceGenerator::CHUNK + 20; $i++) {
        $student = Student::create(['admission_no' => "CHUNK-{$i}", 'first_name' => "Student{$i}", 'last_name' => 'Test', 'gender' => Gender::Male, 'status' => StudentStatus::Active, 'admitted_on' => '2026-04-20']);
        Enrollment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'school_class_id' => $section->school_class_id, 'section_id' => $section->id]);
    }
    $run = FeeInvoiceRun::create(['academic_year_id' => $year->id, 'bs_year' => 2083, 'bs_month' => 8, 'due_on' => '2026-12-01', 'status' => FeeInvoiceRun::RUNNING, 'total' => 121]);
    $generator = app(InvoiceGenerator::class);

    $finished = $generator->continueRun($run, deadline: now()->subSecond());

    expect($finished)->toBeFalse()
        ->and($run->processed)->toBe(InvoiceGenerator::CHUNK)
        ->and(FeeInvoice::count())->toBe(InvoiceGenerator::CHUNK);

    expect($generator->continueRun($run))->toBeTrue()
        ->and($run->fresh()->processed)->toBe(121)
        ->and(FeeInvoice::count())->toBe(121)
        ->and(FeeInvoice::distinct()->count('invoice_no'))->toBe(121);
});

it('shows the run already working on a month instead of starting a second one', function () {
    [, $year] = tuitionClass();
    $run = FeeInvoiceRun::create(['academic_year_id' => $year->id, 'bs_year' => 2083, 'bs_month' => 8, 'due_on' => '2026-12-01', 'status' => FeeInvoiceRun::RUNNING, 'total' => 1]);

    generateBsMonth($year, 8)->assertRedirect(route('admin.fees.invoices.runs.show', $run));

    expect(FeeInvoiceRun::count())->toBe(1)->and(FeeInvoice::count())->toBe(0);
});
