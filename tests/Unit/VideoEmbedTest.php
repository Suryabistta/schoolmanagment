<?php

use App\Support\VideoEmbed;

it('converts trusted video links to embed URLs', function (string $url, ?string $expected) {
    expect(VideoEmbed::fromUrl($url))->toBe($expected);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    ['https://youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    ['https://vimeo.com/123456789', 'https://player.vimeo.com/video/123456789?dnt=1'],
    ['http://www.youtube.com/watch?v=dQw4w9WgXcQ', null],
    ['https://evil.com/watch?v=dQw4w9WgXcQ', null],
    ['https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ', null],
    ['https://www.youtube.com/watch?v=bad"id', null],
    ['javascript:alert(1)', null],
]);
