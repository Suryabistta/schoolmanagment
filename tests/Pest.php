<?php

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\Push\FcmClient;
use App\Services\SchoolManagement\StudentService;
use App\Support\SpamGuard;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\Mailer\SentMessage;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/** School admin of the current test school. */
function schoolAdmin(array $attributes = []): User
{
    return User::factory()->create(['role' => Role::SchoolAdmin, ...$attributes]);
}

function editor(array $attributes = []): User
{
    return User::factory()->create(['role' => Role::Editor, ...$attributes]);
}

/** Platform owner with two-factor sign-in set up (the console requires it); codes from UserFactory::TWO_FACTOR_SECRET. */
function platformOwner(array $attributes = []): User
{
    return User::factory()->withTwoFactor()->create(['role' => Role::PlatformOwner, 'school_id' => null, ...$attributes]);
}

/** Spam-guard fields as a real browser would send them (form shown 10 seconds ago). */
function humanFormFields(int $secondsAgo = 10): array
{
    return [
        SpamGuard::STARTED => Crypt::encryptString((string) now()->subSeconds($secondsAgo)->timestamp),
        SpamGuard::HONEYPOT => '',
    ];
}

function teacher(array $attributes = []): User
{
    return User::factory()->create(['role' => Role::Teacher, ...$attributes]);
}

function accountant(array $attributes = []): User
{
    return User::factory()->create(['role' => Role::Accountant, ...$attributes]);
}

/**
 * School management fixture (fake data only): current year 2083 (+ next year 2084),
 * Grade 5 and Grade 6 each with sections A and B.
 *
 * @return array{year: AcademicYear, next: AcademicYear, g5: SchoolClass, g6: SchoolClass, g5a: Section, g5b: Section, g6a: Section, g6b: Section}
 */
function schoolStructure(): array
{
    $year = AcademicYear::create(['name' => '2083', 'starts_on' => '2026-04-14', 'ends_on' => '2027-04-13', 'is_current' => true]);
    $next = AcademicYear::create(['name' => '2084', 'starts_on' => '2027-04-14', 'ends_on' => '2028-04-12']);
    $g5 = SchoolClass::create(['name' => 'Grade 5', 'sort_order' => 5]);
    $g6 = SchoolClass::create(['name' => 'Grade 6', 'sort_order' => 6]);

    return [
        'year' => $year, 'next' => $next, 'g5' => $g5, 'g6' => $g6,
        'g5a' => $g5->sections()->create(['name' => 'A']), 'g5b' => $g5->sections()->create(['name' => 'B']),
        'g6a' => $g6->sections()->create(['name' => 'A']), 'g6b' => $g6->sections()->create(['name' => 'B']),
    ];
}

/**
 * A PNG of a few dozen bytes whose header declares $width × $height (no pixel data): what a
 * decompression bomb looks like to getimagesize() and the upload rules.
 */
function pngDeclaring(int $width, int $height, string $name = 'photo.png'): UploadedFile
{
    $header = 'IHDR'.pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
    $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header)).pack('N', 0).'IEND'.pack('N', crc32('IEND'));

    return UploadedFile::fake()->createWithContent($name, $png);
}

/** A fake student placed in a section for a year. */
function makeStudent(string $first, Section $section, AcademicYear $year, ?int $roll = null, array $attributes = []): Student
{
    return app(StudentService::class)->create(
        ['first_name' => $first, 'last_name' => 'Testkumar', 'gender' => 'female', 'admitted_on' => '2026-04-20', 'status' => 'active', ...$attributes],
        [],
        ['academic_year_id' => $year->id, 'section_id' => $section->id, 'roll_no' => $roll],
    );
}

/**
 * Every entry of a ZIP file (data exports), by name.
 *
 * @return array<string, string> entry name => contents
 */
function zipEntries(string $path): array
{
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $entries = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entries[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
    }
    $zip->close();

    return $entries;
}

/** Records pushes instead of calling Firebase. Bind with app()->instance(FcmClient::class, $fake). */
class FakeFcm extends FcmClient
{
    /** @var list<array{topic: string, title: string, body: string, data: array, image: ?string}> */
    public array $sent = [];

    public function isConfigured(): bool
    {
        return true;
    }

    public function sendToTopic(string $topic, string $title, string $body, array $data = [], ?string $imageUrl = null): void
    {
        $this->sent[] = ['topic' => $topic, 'title' => $title, 'body' => $body, 'data' => $data, 'image' => $imageUrl];
    }
}

/**
 * Subjects of the emails really sent so far (the array mailer of phpunit.xml), oldest first. With the sync
 * queue of the tests, a queued email is serialised and sent the way the worker sends it, so this shows the
 * language it really goes out in.
 *
 * @return list<string>
 */
function sentMailSubjects(): array
{
    return collect(app('mailer')->getSymfonyTransport()->messages())
        ->map(fn (SentMessage $sent) => $sent->getOriginalMessage()->getSubject())
        ->values()->all();
}

/**
 * Run a queued job the way the queue worker does: with no current school (no request host).
 * Returns the school the job left current (should be null), then puts the test's school back.
 */
function runAsWorker(object $job): ?School
{
    $current = app(CurrentSchool::class);
    $testSchool = $current->get();
    $current->set(null);

    try {
        $job->handle();

        return $current->get();
    } finally {
        $current->set($testSchool);
    }
}
