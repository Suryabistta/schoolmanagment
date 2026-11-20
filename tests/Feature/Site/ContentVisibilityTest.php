<?php

use App\Enums\AchievementCategory;
use App\Enums\PageType;
use App\Models\AcademicProgram;
use App\Models\Achievement;
use App\Models\Event;
use App\Models\Facility;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Models\HomepageSection;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\Page;
use App\Models\TeacherProfile;
use App\Models\Testimonial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('shows published news and hides drafts and scheduled articles', function () {
    $live = NewsArticle::create(['title' => 'Live article', 'status' => 'published', 'published_at' => now()->subDay()]);
    $draft = NewsArticle::create(['title' => 'Draft article', 'status' => 'draft', 'published_at' => now()->subDay()]);
    $scheduled = NewsArticle::create(['title' => 'Future article', 'status' => 'published', 'published_at' => now()->addDay()]);

    $this->get('/news')->assertSee('Live article')->assertDontSee('Draft article')->assertDontSee('Future article');
    $this->get('/')->assertSee('Live article')->assertDontSee('Future article');

    $this->get(route('news.show', $live))->assertOk();
    $this->get(route('news.show', $draft))->assertNotFound();
    $this->get(route('news.show', $scheduled))->assertNotFound();

    $this->travel(2)->days();
    $this->get(route('news.show', $scheduled))->assertOk();
});

it('hides soft-deleted content', function () {
    $article = NewsArticle::create(['title' => 'Removed', 'status' => 'published', 'published_at' => now()->subDay()]);
    $article->delete();

    $this->get('/news/removed')->assertNotFound();
});

it('searches and filters news', function () {
    NewsArticle::create(['title' => 'Science fair winners', 'status' => 'published', 'published_at' => now()->subDay()]);
    NewsArticle::create(['title' => 'Football final', 'status' => 'published', 'published_at' => now()->subDay()]);

    $this->get('/news?q=science')->assertSee('Science fair winners')->assertDontSee('Football final');
    $this->get('/news?q=%25')->assertOk()->assertSee('No news matches');
});

it('separates current and expired notices', function () {
    Notice::create(['title' => 'Current notice', 'status' => 'published', 'published_at' => now()->subDay(), 'expires_at' => today()]);
    Notice::create(['title' => 'Old notice', 'status' => 'published', 'published_at' => now()->subMonth(), 'expires_at' => today()->subDay()]);

    $this->get('/notices')->assertSee('Current notice')->assertDontSee('Old notice');
    $this->get('/notices?archived=1')->assertSee('Old notice')->assertDontSee('Current notice');
    $this->get('/notices/old-notice')->assertOk()->assertSee('This notice has expired');
});

it('lists pinned notices first', function () {
    Notice::create(['title' => 'Regular newer', 'status' => 'published', 'published_at' => now()->subHour()]);
    Notice::create(['title' => 'Pinned older', 'is_pinned' => true, 'status' => 'published', 'published_at' => now()->subWeek()]);

    $this->get('/notices')->assertSeeInOrder(['Pinned older', 'Regular newer']);
});

it('downloads a notice PDF only when published', function () {
    Storage::fake('public');
    $path = UploadedFile::fake()->create('n.pdf', 20, 'application/pdf')->store('notices', 'public');
    $notice = Notice::create(['title' => 'Exam routine', 'attachment' => $path, 'status' => 'published', 'published_at' => now()->subDay()]);

    $this->get(route('notices.download', $notice))->assertOk()->assertDownload('exam-routine.pdf');

    $notice->update(['status' => 'draft']);
    $this->get(route('notices.download', $notice))->assertNotFound();
});

it('separates upcoming and past events', function () {
    Event::create(['title' => 'Sports day', 'starts_at' => now()->addWeek(), 'status' => 'published']);
    Event::create(['title' => 'Last year fair', 'starts_at' => now()->subMonth(), 'status' => 'published']);
    Event::create(['title' => 'Ongoing camp', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'status' => 'published']);

    $this->get('/events')->assertSee('Sports day')->assertSee('Ongoing camp')->assertDontSee('Last year fair');
    $this->get('/events?show=past')->assertSee('Last year fair')->assertDontSee('Sports day');
});

it('only shows published items on listing pages', function (string $model, array $attrs, string $url) {
    $model::create([...$attrs, 'status' => 'published']);
    $model::create([...array_map(fn ($v) => is_string($v) ? 'Hidden '.$v : $v, $attrs), 'status' => 'draft']);

    $first = collect($attrs)->first(fn ($v) => is_string($v));
    $this->get($url)->assertOk()->assertSee($first)->assertDontSee('Hidden '.$first);
})->with([
    'programs' => [AcademicProgram::class, ['name' => 'Primary level'], '/academics'],
    'facilities' => [Facility::class, ['title' => 'Science lab'], '/facilities'],
    'achievements' => [Achievement::class, ['title' => 'Football champions', 'category' => AchievementCategory::Sports], '/achievements'],
    'albums' => [GalleryAlbum::class, ['title' => 'Annual day 2083'], '/gallery'],
]);

it('only shows active team members', function () {
    TeacherProfile::create(['name' => 'Active Teacher', 'designation' => 'Teacher']);
    TeacherProfile::create(['name' => 'Former Teacher', 'designation' => 'Teacher', 'is_active' => false]);

    $this->get('/our-team')->assertSee('Active Teacher')->assertDontSee('Former Teacher');
});

it('shows only published testimonials on the homepage', function () {
    Testimonial::create(['name' => 'Approved Parent', 'body' => 'Great school.', 'status' => 'published']);
    Testimonial::create(['name' => 'Pending Parent', 'body' => 'Not yet approved.', 'status' => 'draft']);

    $this->get('/')->assertSee('Approved Parent')->assertDontSee('Pending Parent');
});

it('hides a homepage section that is switched off', function () {
    Testimonial::create(['name' => 'Approved Parent', 'body' => 'Great school.', 'status' => 'published']);
    HomepageSection::where('key', 'testimonials')->update(['is_active' => false]);

    $this->get('/')->assertDontSee('Approved Parent');
});

it('serves pages only under their own section', function () {
    $about = Page::create(['type' => PageType::About, 'title' => 'Our history', 'status' => 'published']);
    $academic = Page::create(['type' => PageType::Academic, 'title' => 'Curriculum', 'status' => 'published']);

    $this->get('/about/our-history')->assertOk();
    $this->get('/academics/our-history')->assertNotFound();
    $this->get('/academics/curriculum')->assertOk();
    $this->get('/about/curriculum')->assertNotFound();
});

it('shows the privacy link only once the page is published', function () {
    $page = Page::firstWhere('slug', Page::PRIVACY_POLICY); // created as a draft for every new school
    $this->get('/')->assertDontSee('/page/privacy-policy');

    $page->update(['status' => 'published']);
    $this->get('/')->assertSee('/page/privacy-policy');
});

it('shows gallery videos only from trusted hosts', function () {
    $album = GalleryAlbum::create(['title' => 'Videos', 'status' => 'published']);
    GalleryImage::create(['album_id' => $album->id, 'type' => 'video', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
    GalleryImage::create(['album_id' => $album->id, 'type' => 'video', 'video_url' => 'https://evil.example.com/video']);

    $this->get('/gallery/videos')->assertOk()
        ->assertSee('i.ytimg.com/vi/dQw4w9WgXcQ', false)
        ->assertDontSee('evil.example.com', false);
});

it('shows dates in both AD and Bikram Sambat by default', function () {
    NewsArticle::create(['title' => 'Dated article', 'status' => 'published', 'published_at' => '2024-04-13 09:00:00']);

    $this->get('/news/dated-article')->assertSee('13 Apr 2024 (1 Baisakh 2081 BS)');
});
