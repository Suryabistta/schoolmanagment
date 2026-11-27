<?php

use App\Providers\AppServiceProvider;

function bootInProduction(array $config, array $argv = ['artisan', 'queue:work']): void
{
    app()->detectEnvironment(fn () => 'production');
    config($config);
    $original = $_SERVER['argv'];
    $_SERVER['argv'] = $argv;

    try {
        app()->getProvider(AppServiceProvider::class)->boot();
    } finally {
        $_SERVER['argv'] = $original;
    }
}

it('refuses to boot production with debug on and turns debug off for the error page', function () {
    expect(fn () => bootInProduction(['app.debug' => true, 'app.key' => 'base64:'.base64_encode(random_bytes(32))]))
        ->toThrow(RuntimeException::class, 'APP_DEBUG is true in production');

    expect(config('app.debug'))->toBeFalse();
});

it('refuses to boot production without an app key', function () {
    expect(fn () => bootInProduction(['app.debug' => false, 'app.key' => '']))
        ->toThrow(RuntimeException::class, 'APP_KEY is empty in production');
});

it('boots production with debug off and an app key', function () {
    bootInProduction(['app.debug' => false, 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);

    expect(app()->isProduction())->toBeTrue();
});

it('lets the commands that repair the config run', function (string $command) {
    bootInProduction(['app.debug' => true, 'app.key' => ''], ['artisan', $command]);

    expect(config('app.debug'))->toBeTrue();
})->with(['key:generate', 'config:clear', 'config:cache']);

it('does not guard other environments', function () {
    config(['app.debug' => true, 'app.key' => '']);

    app()->getProvider(AppServiceProvider::class)->boot();

    expect(app()->environment())->toBe('testing');
});
