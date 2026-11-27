<?php

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\AcademicProgram;
use App\Models\AdmissionInquiry;
use App\Models\Book;
use App\Models\Certificate;
use App\Models\ContactInquiry;
use App\Models\ExamTerm;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\GalleryAlbum;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Models\Payroll;
use App\Models\StaffMember;
use App\Models\StudentOutpass;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Services\Fees\PaymentService;
use App\Services\Messaging\ConversationService;
use App\Services\Push\FcmClient;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route as RouteDef;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

/*
 * End-to-end smoke crawl: every GET page and API endpoint, as every role, must not crash (no 5xx).
 * Route parameters are filled with the first record of the bound model (or skipped when there is none).
 */

beforeEach(function () {
    $this->app->instance(FcmClient::class, new FakeFcm);
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->guardian = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
    $this->child->guardians()->attach($this->guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->child->school_id]);
    $this->teacherUser = teacher();
    $staff = StaffMember::create(['name' => 'Class Teacher', 'user_id' => $this->teacherUser->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    $this->seed(DemoContentSeeder::class);
    crawlFixtures($this);
});

/** One record of every module, so pages with an id in the URL get crawled too. */
function crawlFixtures($t): void
{
    $s = $t->s;
    $child = $t->child;
    $staff = StaffMember::where('user_id', $t->teacherUser->id)->first();
    $subject = Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Science', 'code' => 'SCI-5', 'credit_hours' => 4, 'theory_full_marks' => 75, 'theory_pass_marks' => 30, 'practical_full_marks' => 25]);
    SubjectTeacher::create(['academic_year_id' => $s['year']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id, 'staff_id' => $staff->id]);
    ExamTerm::create(['academic_year_id' => $s['year']->id, 'name' => 'First Terminal', 'weightage' => 100, 'sort_order' => 1]);
    AcademicProgram::create(['name' => 'Primary', 'status' => 'published']);
    AdmissionInquiry::create(['reference' => 'ADM-2083-0099', 'sequence' => 99, 'bs_year' => 2083, 'guardian_name' => 'Parent', 'student_name' => 'Child', 'phone' => '9841234567', 'applying_grade' => 'Grade 5']);
    ContactInquiry::create(['reference' => 'MSG-2083-0099', 'sequence' => 99, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'A question']);
    Certificate::create(['student_id' => $child->id, 'academic_year_id' => $s['year']->id, 'type' => 'character', 'certificate_no' => 'CC-1', 'issued_on' => today(), 'bs_date' => '2083-08-07', 'class_name' => 'Grade 5 A', 'conduct' => 'Good', 'created_by' => schoolAdmin()->id]);
    FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeInvoice::create([
        'student_id' => $child->id, 'enrollment_id' => $child->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => today(), 'due_on' => today()->addDays(10),
        'subtotal' => 250000, 'discount' => 0, 'amount' => 250000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    app(PaymentService::class)->record($child, 100000, PaymentMethod::Cash, today(), by: schoolAdmin());
    GalleryAlbum::create(['title' => 'Picnic', 'status' => 'published', 'album_date' => '2026-11-01']);
    Homework::create([
        'academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id,
        'staff_id' => $staff->id, 'title' => 'Exercise 3.1', 'description' => 'Questions 1–10.', 'assigned_on' => today(), 'due_on' => today()->addDay(), 'status' => 'assigned',
    ]);
    $building = HostelBuilding::create(['name' => 'Block A', 'type' => 'girls', 'warden_name' => 'Maya', 'warden_phone' => '9841777777']);
    HostelRoom::create(['hostel_building_id' => $building->id, 'room_no' => '101', 'room_type' => 'shared', 'total_beds' => 4, 'monthly_fee' => 5000]);
    Book::create(['accession_no' => 'LIB-1', 'title' => 'Basic Science', 'author' => 'CDC Nepal', 'category' => 'Textbook', 'total_copies' => 3, 'available_copies' => 3]);
    app(ConversationService::class)->startByGuardian($t->guardian, $child, 'Hello teacher');
    StudentOutpass::create(['student_id' => $child->id, 'pass_type' => 'day_outpass', 'reason' => 'Family visit', 'departure_at' => now(), 'expected_return_at' => now()->addHours(2), 'status' => 'approved']);
    Payroll::create(['staff_id' => $staff->id, 'year_bs' => 2083, 'month_bs' => 7, 'basic_salary' => 38000, 'total_allowance' => 4500, 'total_deduction' => 3800, 'net_salary' => 38700, 'payment_status' => 'paid']);
    $vehicle = Vehicle::create(['bus_no' => 'Ba 1 Ka 9999', 'capacity' => 30, 'driver_name' => 'Prem', 'driver_phone' => '9841000000', 'status' => 'active']);
    TransportRoute::create(['name' => 'Route 2', 'vehicle_id' => $vehicle->id, 'start_point' => 'Kalanki', 'end_point' => 'School']);
}

/** @return array{0: list<string>, 1: int} [urls, skipped] */
function crawlUrls(callable $filter): array
{
    $urls = [];
    $skipped = 0;
    foreach (Route::getRoutes() as $route) {
        /** @var RouteDef $route */
        if (! in_array('GET', $route->methods()) || ! $filter($route)) {
            continue;
        }
        $params = [];
        foreach ($route->parameterNames() as $name) {
            $value = crawlParam($route, $name);
            if ($value === null) {
                if (! str_contains($route->uri(), '{'.$name.'?}')) {
                    $skipped++;
                    if (getenv('CRAWL_DEBUG')) {
                        fwrite(STDERR, "SKIP {$route->uri()} [{$name}]\n");
                    }

                    continue 2;
                }

                continue;
            }
            $params[$name] = $value;
        }
        $uri = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => (string) ($params[$m[1]] ?? ''), $route->uri());
        $urls[] = '/'.trim(preg_replace('#/+#', '/', $uri), '/');
    }

    return [array_values(array_unique($urls)), $skipped];
}

function crawlParam(RouteDef $route, string $name): string|int|null
{
    foreach ($route->signatureParameters() as $p) {
        $type = $p->getType()?->getName();
        if ($p->getName() === Str::camel($name) && $type && is_subclass_of($type, Model::class)) {
            $model = $type::query()->first();

            return $model?->getRouteKey();
        }
    }

    return match (true) {
        str_contains($route->uri(), 'admission-inquiries') => AdmissionInquiry::query()->value('reference'),
        str_contains($route->uri(), 'contact-inquiries') => ContactInquiry::query()->value('reference'),
        default => null,
    };
}

/** GET each url; return the ones that crashed. */
function crawl($test, array $urls, bool $json = false): array
{
    $broken = [];
    foreach ($urls as $url) {
        try {
            $res = $json ? $test->getJson($url) : $test->get($url);
            if ($res->status() >= 500) {
                $broken[] = $url.' → '.$res->status().' '.mb_substr(strip_tags((string) ($res->exception?->getMessage() ?? '')), 0, 200);
            }
        } catch (Throwable $e) {
            $broken[] = $url.' → '.get_class($e).': '.mb_substr($e->getMessage(), 0, 200);
        }
    }

    return $broken;
}

it('serves every admin page to each staff role without errors', function (string $role) {
    $user = match ($role) {
        'admin' => schoolAdmin(), 'teacher' => $this->teacherUser, 'accountant' => accountant(), 'editor' => editor(),
    };
    $this->actingAs($user);
    [$urls, $skipped] = crawlUrls(fn (RouteDef $r) => str_starts_with((string) $r->getName(), 'admin.') && ! str_contains((string) $r->getName(), 'export') && ! str_contains((string) $r->getName(), 'backup'));

    expect($urls)->not->toBeEmpty();
    expect(crawl($this, $urls))->toBe([]);
})->with(['admin', 'teacher', 'accountant', 'editor']);

it('serves every public page without errors, in English and Nepali', function (string $locale) {
    [$urls] = crawlUrls(fn (RouteDef $r) => ! str_starts_with($r->uri(), 'api') && ! str_starts_with((string) $r->getName(), 'admin.')
        && ! str_starts_with((string) $r->getName(), 'console.') && ! in_array('auth', $r->gatherMiddleware()) && ! str_contains($r->uri(), 'livewire'));
    $this->withCookie('site_locale', $locale)->withSession(['site_locale' => $locale]);

    expect(crawl($this, $urls))->toBe([]);
})->with(['en', 'ne']);

it('serves every console page to the platform owner without errors', function () {
    $this->actAsConsole();
    $this->actingAs(platformOwner());
    [$urls] = crawlUrls(fn (RouteDef $r) => str_starts_with((string) $r->getName(), 'console.') && ! str_contains((string) $r->getName(), 'export'));

    expect(crawl($this, $urls))->toBe([]);
});

it('serves every portal API endpoint to each app role without errors', function (string $role) {
    $account = match ($role) {
        'guardian' => $this->guardian, 'student' => $this->child, 'teacher' => $this->teacherUser, 'admin' => schoolAdmin(), 'accountant' => accountant(),
    };
    Sanctum::actingAs($account, ['portal']);
    [$urls] = crawlUrls(fn (RouteDef $r) => str_starts_with($r->uri(), 'api/') && in_array('auth:sanctum', $r->gatherMiddleware()));

    foreach (['en', 'ne'] as $lang) {
        $this->withHeader('Accept-Language', $lang);
        expect(crawl($this, $urls, json: true))->toBe([]);
    }
})->with(['guardian', 'student', 'teacher', 'admin', 'accountant']);

it('serves every admin page and app endpoint of a brand-new school (no year, no classes yet) without errors', function (string $role) {
    $fresh = $this->makeSchool('fresh');
    $this->actAsSchool($fresh);
    $user = match ($role) {
        'admin' => schoolAdmin(), 'teacher' => teacher(), 'accountant' => accountant(),
    };

    $this->actingAs($user);
    [$pages] = crawlUrls(fn (RouteDef $r) => str_starts_with((string) $r->getName(), 'admin.') && ! str_contains((string) $r->getName(), 'export') && ! str_contains((string) $r->getName(), 'backup'));
    expect($pages)->not->toBeEmpty()
        ->and(crawl($this, $pages))->toBe([]);

    Sanctum::actingAs($user, ['portal']);
    [$api] = crawlUrls(fn (RouteDef $r) => str_starts_with($r->uri(), 'api/') && in_array('auth:sanctum', $r->gatherMiddleware()));
    expect(crawl($this, $api, json: true))->toBe([]);
})->with(['admin', 'teacher', 'accountant']);
