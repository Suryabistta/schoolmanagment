<?php

use App\Enums\SchoolStatus;
use App\Mail\NewInquiryNotification;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\SchoolDomain;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;
use App\Tenancy\HostResolver;
use Illuminate\Support\Facades\Mail;

function apiModule(string $key, ?bool $on): void
{
    app(ModuleManager::class)->override(test()->school, $key, $on);
}

it('returns the school profile with enabled sections', function () {
    app(SettingsService::class)->set(['school_name' => 'Test School', 'school_name_np' => 'टेस्ट विद्यालय', 'phone' => '01-5550000']);
    apiModule('gallery', false);

    $this->getJson('/api/v1/school')
        ->assertOk()
        ->assertJsonPath('data.name', 'Test School')
        ->assertJsonPath('data.name_ne', 'टेस्ट विद्यालय')
        ->assertJsonPath('data.contact.admission_phone', '01-5550000')
        ->assertJsonPath('data.timezone', 'Asia/Kathmandu')
        ->assertJsonPath('data.website_url', 'http://test.localhost/')
        ->assertJson(fn ($json) => $json->where('data.modules', fn ($m) => $m->contains('news') && ! $m->contains('gallery'))->etc());
});

it('lists published notices with AD and BS dates and paginates', function () {
    $cat = NoticeCategory::create(['name' => 'Exams']);
    Notice::create(['title' => 'Exam routine', 'category_id' => $cat->id, 'status' => 'published', 'published_at' => '2026-11-19 09:00:00', 'description' => '<p>Routine</p>']);
    Notice::create(['title' => 'Draft notice', 'status' => 'draft']);

    $this->getJson('/api/v1/notices?per_page=5')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Exam routine')
        ->assertJsonPath('data.0.category.name', 'Exams')
        ->assertJsonPath('data.0.published_at.iso', '2026-11-19')
        ->assertJsonPath('data.0.published_at.bs', '3 Mangsir 2083')
        ->assertJsonPath('data.0.web_url', 'http://test.localhost/notices/exam-routine')
        ->assertJsonMissingPath('data.0.content_html')
        ->assertJsonPath('meta.per_page', 5)
        ->assertJsonPath('categories.0.slug', 'exams');

    $this->getJson('/api/v1/notices/exam-routine')->assertOk()->assertJsonPath('data.content_html', '<p>Routine</p>');
    $this->getJson('/api/v1/notices/draft-notice')->assertNotFound()->assertJsonStructure(['message']);
});

it('serves news, events and gallery details', function () {
    NewsArticle::create(['title' => 'Sports day', 'excerpt' => 'Fun', 'content' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    NewsArticle::create(['title' => 'Tomorrow news', 'status' => 'published', 'published_at' => now()->addDay()]);
    Event::create(['title' => 'Parents meeting', 'status' => 'published', 'starts_at' => '2026-12-01 10:00:00']);
    GalleryAlbum::create(['title' => 'Picnic', 'status' => 'published', 'album_date' => '2026-11-01']);

    $this->getJson('/api/v1/news')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'sports-day');
    $this->getJson('/api/v1/news/sports-day')->assertJsonPath('data.content_html', '<p>Body</p>');
    $this->getJson('/api/v1/news/tomorrow-news')->assertNotFound();

    $this->travelTo('2026-11-20');
    $this->getJson('/api/v1/events')->assertJsonPath('data.0.starts_at.iso', '2026-12-01T10:00:00+05:45');
    $this->getJson('/api/v1/events/parents-meeting')->assertOk()->assertJsonPath('data.albums', []);

    $this->getJson('/api/v1/gallery')->assertJsonPath('data.0.title', 'Picnic')->assertJsonPath('data.0.items_count', 0);
    $this->getJson('/api/v1/gallery/picnic')->assertJsonPath('data.items', []);
});

it('returns the home screen in one call', function () {
    Notice::create(['title' => 'Holiday', 'status' => 'published', 'published_at' => now()->subHour()]);
    apiModule('news', false);

    $this->getJson('/api/v1/home')
        ->assertOk()
        ->assertJsonPath('data.notices.0.title', 'Holiday')
        ->assertJsonPath('data.news', []);
});

it('hides sections whose module is off, and the whole API when the api module is off', function () {
    apiModule('notices', false);
    $this->getJson('/api/v1/notices')->assertNotFound();

    apiModule('api', false);
    $this->getJson('/api/v1/school')->assertNotFound();
    $this->get('/')->assertOk(); // the website is unaffected
});

it('never leaks another school\'s content', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => Notice::create(['title' => 'Other school notice', 'status' => 'published', 'published_at' => now()->subDay()]));

    $this->getJson('/api/v1/notices')->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/notices/other-school-notice')->assertNotFound();
    $this->getJson('http://other.localhost/api/v1/notices')->assertJsonPath('data.0.title', 'Other school notice');
});

it('answers on the subdomain without redirecting, using the primary domain for links', function () {
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'test-school.edu.np', 'verified_at' => now(), 'is_primary' => true]);
    HostResolver::forget('test.localhost');

    $this->getJson('http://test.localhost/api/v1/school')->assertOk()->assertJsonPath('data.website_url', 'http://test-school.edu.np/');
});

it('returns JSON errors for suspended schools and unknown hosts', function () {
    $this->getJson('http://nobody.localhost/api/v1/school')->assertNotFound()->assertJsonStructure(['message']);

    $this->school->update(['status' => SchoolStatus::Suspended]);
    HostResolver::forget('test.localhost');
    $this->getJson('/api/v1/school')->assertStatus(503)->assertJsonPath('message', 'This school is temporarily unavailable.');
});

it('accepts an admission inquiry from the app', function () {
    Mail::fake();
    app(SettingsService::class)->set(['notification_email' => 'office@example.com']);

    $this->postJson('/api/v1/admission-inquiries', [
        'guardian_name' => 'Sita Sharma', 'student_name' => 'Ram Sharma', 'phone' => '+977 984-123-4567',
        'applying_grade' => 'Grade 8', 'consent' => true,
    ])->assertCreated()->assertJsonPath('data.reference', fn ($r) => str_starts_with($r, 'ADM-'));

    expect(AdmissionInquiry::first()->phone)->toBe('9841234567');
    Mail::assertSent(NewInquiryNotification::class);
});

it('validates app form submissions as JSON', function () {
    $this->postJson('/api/v1/admission-inquiries', ['phone' => '12345'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['guardian_name', 'student_name', 'phone', 'applying_grade', 'consent']);

    $this->postJson('/api/v1/contact', ['name' => 'Hari', 'subject' => 'Bus', 'message' => 'Is there a bus to Bhaktapur?'])
        ->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);
});

it('accepts a contact message and rate-limits the forms', function () {
    Mail::fake();
    $payload = ['name' => 'Hari', 'phone' => '9801234567', 'subject' => 'Bus', 'message' => 'Is there a bus to Bhaktapur?'];

    $this->postJson('/api/v1/contact', $payload)->assertCreated();
    $this->postJson('/api/v1/contact', $payload)->assertCreated();
    $this->postJson('/api/v1/contact', $payload)->assertCreated();
    $this->postJson('/api/v1/contact', $payload)->assertTooManyRequests();

    expect(ContactInquiry::count())->toBe(3);
});

it('lists schools with the API switched on in the platform directory', function () {
    $this->makeSchool('everest', ['name' => 'Everest Academy']);
    $closed = $this->makeSchool('closed', ['name' => 'Everest Closed']);
    app(ModuleManager::class)->override($closed, 'api', false);

    $this->actAsConsole();

    $this->getJson('/api/v1/schools?q=everest')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'everest')
        ->assertJsonPath('data.0.api_url', 'http://everest.localhost/api/v1');
});

it('silently drops app form submissions that fill the honeypot', function (string $url, array $payload) {
    Mail::fake();

    $this->postJson($url, [...$payload, 'website' => 'http://spam.example'])
        ->assertCreated()
        ->assertJsonPath('data.reference', fn (string $reference) => str_ends_with($reference, '-0000'));

    expect(AdmissionInquiry::count() + ContactInquiry::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'contact' => ['/api/v1/contact', ['name' => 'Hari', 'phone' => '9801234567', 'subject' => 'Bus', 'message' => 'Is there a bus to Bhaktapur?']],
    'admission' => ['/api/v1/admission-inquiries', ['guardian_name' => 'Sita Sharma', 'student_name' => 'Ram Sharma', 'phone' => '9841234567', 'applying_grade' => 'Grade 8', 'consent' => true]],
]);
