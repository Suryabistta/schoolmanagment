<?php

use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\Notice;
use App\Services\Fees\BsCalendar;
use App\Services\SettingsService;

it('renders the public site in English by default', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('About Us')
        ->assertDontSee('हाम्रो बारेमा');
});

it('switches to Nepali with ?lang=ne and remembers the choice', function () {
    $this->get('/?lang=ne')
        ->assertOk()
        ->assertSee('<html lang="ne">', false)
        ->assertSee('हाम्रो बारेमा')
        ->assertSee('सम्पर्क')
        ->assertSessionHas('site_locale', 'ne')
        ->assertCookie('site_locale', 'ne', false);

    // Same session, no query parameter: still Nepali.
    $this->get('/about')->assertOk()->assertSee('<html lang="ne">', false)->assertSee('हाम्रो बारेमा');

    $this->get('/?lang=en')->assertSee('<html lang="en">', false)->assertSee('About Us');
});

it('ignores unsupported languages', function () {
    $this->get('/?lang=fr')->assertOk()->assertSee('<html lang="en">', false)->assertSessionMissing('site_locale');
});

it('uses the school default language when the visitor has not chosen one', function () {
    app(SettingsService::class)->set(['site_locale' => 'ne']);

    $this->get('/')->assertOk()->assertSee('<html lang="ne">', false)->assertSee('हाम्रो बारेमा');
});

it('marks the active language in the switcher', function () {
    $this->get('/contact?lang=ne')
        ->assertSee('lang="ne" hreflang="ne"', false)
        ->assertSee('aria-current="true"', false)
        ->assertSee('नेपाली')
        ->assertSee('English');
});

it('keeps the admin in English even after choosing Nepali on the website', function () {
    $this->get('/?lang=ne')->assertSee('<html lang="ne">', false);

    $this->actingAs(schoolAdmin())->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<html lang="en"', false)
        ->assertDontSee('हाम्रो बारेमा');
});

it('keeps the admin in English when the school default is Nepali', function () {
    app(SettingsService::class)->set(['site_locale' => 'ne']);

    $this->actingAs(schoolAdmin())->get(route('admin.dashboard'))->assertOk()->assertSee('<html lang="en"', false);
});

it('links each language version with hreflang', function () {
    $this->get('/about?lang=ne')
        ->assertSee('hreflang="en" href="'.public_url('/about').'?lang=en"', false)
        ->assertSee('hreflang="ne" href="'.public_url('/about').'?lang=ne"', false)
        ->assertSee('hreflang="x-default" href="'.public_url('/about').'"', false)
        ->assertSee('<link rel="canonical" href="'.public_url('/about').'?lang=ne">', false)
        ->assertSee('content="ne_NP"', false);
});

it('shows Nepali validation messages on public forms', function () {
    $this->from('/contact')->post('/contact?lang=ne', humanFormFields())->assertRedirect('/contact');

    $this->get('/contact')->assertSee('नाम आवश्यक छ।');
});

it('shows the 404 page in the chosen language', function () {
    // Unknown URLs skip the route middleware (and the session), so the remembered cookie decides.
    $this->withUnencryptedCookie('site_locale', 'ne')->get('/no-such-page')->assertNotFound()->assertSee('पृष्ठ भेटिएन');
    $this->get('/no-such-page?lang=ne')->assertNotFound()->assertSee('<html lang="ne">', false);
});

it('uses Nepali word order and digits in pagination, and Nepali BS month names on fee pages', function () {
    expect(BsCalendar::monthLabel(2083, 8, 'ne'))->toBe('मंसिर २०८३')
        ->and(BsCalendar::monthLabel(2083, 8, 'en'))->toBe('Mangsir 2083');

    foreach (range(1, 25) as $i) {
        Notice::create(['title' => "Notice {$i}", 'status' => 'published', 'published_at' => now()->subMinutes($i)]);
    }
    $this->get('/notices?lang=ne')->assertOk()->assertSee('नतिजामध्ये', false)->assertDontSee('Showing');
    $this->get('/notices?lang=en')->assertOk()->assertSee('Showing', false);
});

it('shows the school\'s own Nepali homepage text on the Nepali site, falling back to English', function () {
    HeroSlide::create(['heading' => 'Learning for life', 'is_active' => true, 'sort_order' => 1,
        'translations' => ['ne' => ['heading' => 'जीवनका लागि शिक्षा']]]);
    app(SettingsService::class)->set(['tagline' => 'Excellence in Education', 'tagline_np' => 'शिक्षामा उत्कृष्टता']);

    $this->get('/?lang=ne')->assertOk()->assertSee('जीवनका लागि शिक्षा')->assertSee('शिक्षामा उत्कृष्टता');
    $this->get('/?lang=en')->assertOk()->assertSee('Learning for life')->assertDontSee('जीवनका लागि शिक्षा');
});

it('sanitizes Nepali rich text and saves slide translations from the admin', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.homepage.slides.store'), [
        'heading' => 'Learning', 'is_active' => '1', 'translations' => ['ne' => ['heading' => 'सिकाइ', 'description' => '']],
    ])->assertRedirect();
    expect(HeroSlide::sole()->translations)->toBe(['ne' => ['heading' => 'सिकाइ']]);

    $section = new HomepageSection;
    $section->setTranslations(['ne' => ['content' => '<p>नमस्ते</p><script>alert(1)</script>']]);
    expect($section->translations['ne']['content'])->toBe('<p>नमस्ते</p>');
});
