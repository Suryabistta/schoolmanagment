<?php

use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\Statistic;
use App\Models\Testimonial;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

function sectionsPayload(array $overrides = []): array
{
    $sections = [];
    foreach (HomepageSection::KEYS as $key) {
        $sections[$key] = ['is_active' => 1, 'title' => null, 'subtitle' => null];
    }

    return ['sections' => array_replace_recursive($sections, $overrides['sections'] ?? []), 'reasons' => $overrides['reasons'] ?? []];
}

it('shows the homepage manager', function () {
    $this->get('/admin/homepage')->assertOk()->assertSee('Main banner')->assertSee('Why choose us')->assertSee('Admissions call to action');
});

it('saves section switches, headings, welcome text and reasons', function () {
    Testimonial::create(['name' => 'Happy Parent', 'body' => 'Great school.', 'status' => 'published']);

    $this->put('/admin/homepage', sectionsPayload([
        'sections' => [
            'welcome' => ['title' => 'Namaste and welcome', 'content' => '<p>We are glad you are here.</p><script>x</script>'],
            'testimonials' => ['is_active' => 0],
        ],
        'reasons' => [
            ['icon' => 'trophy', 'title' => 'Strong SEE results', 'text' => 'Consistently high GPA.'],
            ['icon' => 'heart', 'title' => 'Caring teachers', 'text' => 'Every child is known.'],
        ],
    ]))->assertRedirect('/admin/homepage')->assertSessionHasNoErrors();

    $welcome = HomepageSection::firstWhere('key', 'welcome');
    expect($welcome->content)->not->toContain('<script')
        ->and(HomepageSection::firstWhere('key', 'why_choose')->data['items'])->toHaveCount(2);

    $this->get('/')
        ->assertSee('Namaste and welcome')
        ->assertSee('We are glad you are here.')
        ->assertSeeInOrder(['Strong SEE results', 'Caring teachers'])
        ->assertDontSee('Happy Parent');
});

it('validates reasons and ignores unknown section keys', function () {
    $this->put('/admin/homepage', sectionsPayload(['reasons' => [['icon' => 'skull', 'title' => '', 'text' => '']]]))
        ->assertSessionHasErrors(['reasons.0.icon', 'reasons.0.title', 'reasons.0.text']);

    $tooMany = array_fill(0, 10, ['icon' => 'heart', 'title' => 'T', 'text' => 'X']);
    $this->put('/admin/homepage', sectionsPayload(['reasons' => $tooMany]))->assertSessionHasErrors('reasons');

    $payload = sectionsPayload();
    $payload['sections']['injected'] = ['is_active' => 1, 'title' => 'Bad'];
    $this->put('/admin/homepage', $payload)->assertSessionHasNoErrors();
    expect(HomepageSection::where('key', 'injected')->exists())->toBeFalse();
});

it('manages banner slides', function () {
    Storage::fake('public');

    $this->post('/admin/homepage/slides', [
        'heading' => 'Admissions open for 2083', 'description' => 'Join us.',
        'primary_label' => 'Apply', 'primary_url' => '/admissions', 'is_active' => 1,
        'image' => UploadedFile::fake()->image('campus.jpg', 2400, 1200),
    ])->assertRedirect('/admin/homepage')->assertSessionHasNoErrors();

    $slide = HeroSlide::first();
    expect($slide->image)->toStartWith("schools/{$this->school->id}/banners/");
    $this->get('/')->assertSee('Admissions open for 2083')->assertSee('href="/admissions"', false);

    $this->put("/admin/homepage/slides/{$slide->id}", ['heading' => 'Hidden now', 'is_active' => 0])->assertSessionHasNoErrors();
    $this->get('/')->assertDontSee('Hidden now');

    $image = $slide->fresh()->image;
    $this->delete("/admin/homepage/slides/{$slide->id}")->assertRedirect('/admin/homepage');
    expect(HeroSlide::count())->toBe(0);
    Storage::disk('public')->assertMissing($image);
});

it('only allows safe banner links', function (string $url) {
    $this->post('/admin/homepage/slides', ['heading' => 'x', 'primary_label' => 'Go', 'primary_url' => $url])->assertSessionHasErrors('primary_url');
})->with(['javascript:alert(1)', '//evil.com', 'http://insecure.com', 'admissions', 'data:text/html,hi']);

it('requires a button label when a link is given', function () {
    $this->post('/admin/homepage/slides', ['heading' => 'x', 'primary_url' => '/about'])->assertSessionHasErrors('primary_label');
});

it('reorders slides', function () {
    $a = HeroSlide::create(['heading' => 'A', 'sort_order' => 0]);
    $b = HeroSlide::create(['heading' => 'B', 'sort_order' => 1]);

    $this->patch("/admin/homepage/slides/{$b->id}/move", ['direction' => 'up']);

    expect(HeroSlide::orderBy('sort_order')->pluck('heading')->all())->toBe(['B', 'A']);
});

it('manages statistics', function () {
    $this->post('/admin/homepage/statistics', ['value' => '850', 'suffix' => '+', 'label' => 'Students enrolled', 'is_active' => 1])
        ->assertRedirect('/admin/homepage');
    $this->get('/')->assertSee('850')->assertSee('Students enrolled');

    $stat = Statistic::first();
    $this->put("/admin/homepage/statistics/{$stat->id}", ['value' => '900', 'label' => 'Students', 'is_active' => 1]);
    expect($stat->fresh()->value)->toBe('900');

    $second = Statistic::create(['value' => '48', 'label' => 'Teachers', 'sort_order' => 5]);
    $this->patch("/admin/homepage/statistics/{$second->id}/move", ['direction' => 'up']);
    expect(Statistic::orderBy('sort_order')->pluck('label')->all())->toBe(['Teachers', 'Students']);

    $this->delete("/admin/homepage/statistics/{$stat->id}");
    expect(Statistic::count())->toBe(1);
});

it('validates statistics', function () {
    $this->post('/admin/homepage/statistics', ['value' => str_repeat('9', 30), 'label' => ''])->assertSessionHasErrors(['value', 'label']);
});

it('cannot reach another school\'s slides or statistics', function () {
    $other = $this->makeSchool('other');
    [$slide, $stat] = app(CurrentSchool::class)->run($other, fn () => [
        HeroSlide::create(['heading' => 'Theirs']),
        Statistic::create(['value' => '1', 'label' => 'Theirs']),
    ]);
    app(CurrentSchool::class)->set($this->school);

    $this->get("/admin/homepage/slides/{$slide->id}/edit")->assertNotFound();
    $this->delete("/admin/homepage/slides/{$slide->id}")->assertNotFound();
    $this->put("/admin/homepage/statistics/{$stat->id}", ['value' => '2', 'label' => 'x'])->assertNotFound();
    $this->get('/admin/homepage')->assertDontSee('Theirs');
});

it('requires sign-in', function () {
    auth()->logout();
    $this->get('/admin/homepage')->assertRedirect('/admin/login');
    $this->put('/admin/homepage', sectionsPayload())->assertRedirect('/admin/login');
});
