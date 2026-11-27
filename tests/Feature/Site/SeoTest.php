<?php

use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\Page;
use App\Models\SchoolDomain;
use App\Services\ContentService;
use App\Services\MediaService;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use App\Services\SitemapBuilder;
use App\Tenancy\HostResolver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => config(['seo.indexable' => true]));

function publishedNews(string $title, array $attributes = []): NewsArticle
{
    return NewsArticle::create(['title' => $title, 'status' => 'published', 'published_at' => now()->subDay(), ...$attributes]);
}

it('prints title, description, canonical and share tags', function () {
    $article = publishedNews('Science fair winners', ['excerpt' => 'Our students won three prizes.']);

    $this->get(route('news.show', $article))
        ->assertOk()
        ->assertSee('<title>Science fair winners | Test School</title>', false)
        ->assertSee('<meta name="description" content="Our students won three prizes.">', false)
        ->assertSee('<link rel="canonical" href="http://test.localhost/news/science-fair-winners">', false)
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta name="robots" content="index, follow', false);
});

it('uses the search title and description when an editor sets them', function () {
    $article = publishedNews('Long internal title', ['seo_title' => 'Short search title', 'seo_description' => 'Written for Google.']);

    $this->get(route('news.show', $article))
        ->assertSee('<title>Short search title | Test School</title>', false)
        ->assertSee('content="Written for Google."', false);
});

it('drops filters from the canonical URL but keeps the page number', function () {
    $this->get('/news?category=sports&utm_source=fb')->assertSee('<link rel="canonical" href="http://test.localhost/news">', false);
    $this->get('/news?page=2')->assertSee('<link rel="canonical" href="http://test.localhost/news?page=2">', false);
});

it('points canonical, share and sitemap URLs at the primary custom domain', function () {
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'test-school.edu.np', 'verified_at' => now(), 'is_primary' => true]);
    $this->school->refresh();
    HostResolver::forget('test-school.edu.np');
    publishedNews('Domain news');

    $this->get('http://test-school.edu.np/news/domain-news')
        ->assertSee('<link rel="canonical" href="http://test-school.edu.np/news/domain-news">', false);

    $this->get('http://test-school.edu.np/sitemap.xml')
        ->assertSee('<loc>http://test-school.edu.np/news/domain-news</loc>', false)
        ->assertDontSee('test.localhost');

    $this->get('http://test-school.edu.np/robots.txt')->assertSee('Sitemap: http://test-school.edu.np/sitemap.xml');
});

it('keeps previews, searches, thank-you pages and non-production sites out of search results', function () {
    $draft = NewsArticle::create(['title' => 'Draft preview', 'status' => 'draft']);
    $this->actingAs(editor());

    $this->get(route('admin.news.preview', $draft))->assertSee('content="noindex, nofollow"', false);
    $this->get('/news?q=exam')->assertSee('content="noindex, nofollow"', false);

    config(['seo.indexable' => false]);
    $this->get('/')->assertSee('content="noindex, nofollow"', false);
    $this->get('/robots.txt')->assertSee("Disallow: /\n", false);
});

it('adds School structured data on the homepage', function () {
    app(SettingsService::class)->set(['phone' => '01-5550000', 'address' => 'Kathmandu-10', 'established_year' => 1998]);

    $html = $this->get('/')->assertOk()->getContent();
    preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
    $data = json_decode($m[1], true);

    expect($data['@type'])->toBe('School')
        ->and($data['url'])->toBe('http://test.localhost/')
        ->and($data['telephone'])->toBe('01-5550000')
        ->and($data['foundingDate'])->toBe('1998')
        ->and($data['address']['addressCountry'])->toBe('NP');
});

it('adds Event structured data with the Nepal time offset', function () {
    $event = Event::create(['title' => 'Sports week', 'status' => 'published', 'starts_at' => '2026-12-01 10:00:00', 'location' => 'School ground']);

    $html = $this->get(route('events.show', $event))->assertOk()->getContent();

    expect($html)->toContain('"@type":"Event"')
        ->toContain('"startDate":"2026-12-01T10:00:00+05:45"')
        ->toContain('"@type":"BreadcrumbList"');
});

it('cannot be broken out of by content containing a closing script tag', function () {
    $article = publishedNews('Tricky </script><script>alert(1)</script> title');

    $this->get(route('news.show', $article))
        ->assertOk()
        ->assertDontSee('</script><script>alert(1)', false);
});

it('lists only published content of enabled modules in the sitemap', function () {
    publishedNews('Listed news');
    NewsArticle::create(['title' => 'Hidden draft', 'status' => 'draft']);
    Notice::create(['title' => 'Listed notice', 'status' => 'published', 'published_at' => now()->subDay()]);
    Page::create(['type' => 'general', 'title' => 'Fee structure', 'status' => 'published']);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>http://test.localhost/news/listed-news</loc>', false)
        ->assertSee('<loc>http://test.localhost/notices/listed-notice</loc>', false)
        ->assertSee('<loc>http://test.localhost/page/fee-structure</loc>', false)
        ->assertDontSee('hidden-draft');

    app(ModuleManager::class)->override($this->school, 'news', false);
    app(SitemapBuilder::class)::forget();

    $this->get('/sitemap.xml')->assertDontSee('/news')->assertSee('/notices/listed-notice');
});

it('refreshes the cached sitemap when content is published', function () {
    $this->get('/sitemap.xml')->assertDontSee('fresh-news');

    app(ContentService::class)->save(new NewsArticle, ['title' => 'Fresh news', 'status' => 'published', 'published_at' => now()->subMinute()]);

    $this->get('/sitemap.xml')->assertSee('/news/fresh-news');
});

it('serves a per-school robots.txt that hides the admin', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Disallow: /admin')
        ->assertSee('Sitemap: http://test.localhost/sitemap.xml');
});

it('never lets search engines index the platform console', function () {
    $this->actAsConsole();

    $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);
});

it('saves a share image and a Search Console code from the settings page', function () {
    Storage::fake('public');
    $this->actingAs(schoolAdmin());
    $values = app(SettingsService::class)->all();

    $this->put(route('admin.settings.update'), [
        ...array_intersect_key($values, array_flip(['school_name', 'date_display', 'color_primary', 'color_secondary', 'color_accent'])),
        'share_image' => UploadedFile::fake()->image('share.jpg', 1200, 630),
        'google_site_verification' => '<meta name="google-site-verification" content="abc_DEF-123" />',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->get('/')
        ->assertSee('<meta name="google-site-verification" content="abc_DEF-123">', false)
        ->assertSee('<meta property="og:image" content="http://test.localhost/storage/schools/'.$this->school->id.'/share/', false);
});

it('serves uploads from whichever domain the school is viewed on', function () {
    expect(MediaService::url('schools/1/x.webp'))->toBe('/storage/schools/1/x.webp');
});
