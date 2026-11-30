<?php

use App\Services\ModuleManager;
use App\Support\AppDownload;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

it('downloads the Android app from /app once a build is uploaded', function () {
    Storage::disk('public')->put(AppDownload::PATH, str_repeat('x', 3 * 1024 * 1024));

    $response = $this->get('/app')->assertOk()
        ->assertHeader('Content-Type', AppDownload::MIME_TYPE)
        ->assertDownload(AppDownload::FILE_NAME);

    expect($response->baseResponse->getFile()->getSize())->toBe(3 * 1024 * 1024);
});

it('answers 404 while no build is uploaded, and shows no link', function () {
    $this->get('/app')->assertNotFound();
    $this->get('/')->assertOk()->assertDontSee('Get the Android app');
});

it('links the app in the website footer with its size', function () {
    Storage::disk('public')->put(AppDownload::PATH, str_repeat('x', 24 * 1024 * 1024));

    $this->get('/')->assertOk()
        ->assertSee('Get the Android app')
        ->assertSee(route('app.download'), false)
        ->assertSee('24 MB');
});

it('offers no app to a school that does not use it', function () {
    Storage::disk('public')->put(AppDownload::PATH, 'apk');
    app(ModuleManager::class)->override($this->school, 'portal', false);

    $this->get('/app')->assertNotFound();
    $this->get('/')->assertOk()->assertDontSee('Get the Android app');
});
