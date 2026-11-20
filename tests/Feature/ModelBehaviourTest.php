<?php

use App\Models\NewsArticle;
use App\Models\Page;

it('generates unique slugs, including against deleted rows', function () {
    $a = NewsArticle::create(['title' => 'Sports Week 2083']);
    $b = NewsArticle::create(['title' => 'Sports Week 2083']);
    $b->delete();
    $c = NewsArticle::create(['title' => 'Sports Week 2083']);

    expect([$a->slug, $b->slug, $c->slug])->toBe(['sports-week-2083', 'sports-week-2083-2', 'sports-week-2083-3']);
});

it('transliterates Nepali titles into a readable ASCII slug', function () {
    $article = NewsArticle::create(['title' => 'वार्षिकोत्सव']);

    expect($article->slug)->toMatch('/^[a-z0-9-]+$/')->not->toBeEmpty();
});

it('falls back to a random slug when a title has no usable characters', function () {
    expect(NewsArticle::create(['title' => '!!!'])->slug)->toMatch('/^[a-z0-9]{8}$/');
});

it('strips dangerous HTML from rich text on save', function () {
    $page = Page::create([
        'title' => 'Test',
        'content' => '<h2>Hello</h2><script>alert(1)</script><p onclick="x()">Safe <a href="javascript:alert(1)">link</a></p><iframe src="https://evil.test"></iframe>',
    ]);

    expect($page->fresh()->content)
        ->toContain('<h2>Hello</h2>')
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:')
        ->not->toContain('<iframe');
});
