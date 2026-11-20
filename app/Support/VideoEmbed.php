<?php

namespace App\Support;

/**
 * Converts a YouTube or Vimeo page link into a privacy-friendly embed URL.
 * Any other host returns null, so only trusted players are ever embedded.
 */
final class VideoEmbed
{
    public static function fromUrl(?string $url): ?string
    {
        if (! $url || ! ($parts = parse_url($url)) || ($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        $host = strtolower(preg_replace('/^(www\.|m\.)/', '', $parts['host'] ?? ''));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $youtubeId = match (true) {
            $host === 'youtu.be' => ltrim($path, '/'),
            $host === 'youtube.com' && $path === '/watch' => $query['v'] ?? null,
            $host === 'youtube.com' && preg_match('#^/(shorts|embed|live)/([^/]+)#', $path, $m) === 1 => $m[2],
            default => null,
        };

        if ($youtubeId && preg_match('/^[A-Za-z0-9_-]{11}$/', $youtubeId)) {
            return "https://www.youtube-nocookie.com/embed/{$youtubeId}";
        }

        if ($host === 'vimeo.com' && preg_match('#^/(\d{6,12})$#', $path, $m)) {
            return "https://player.vimeo.com/video/{$m[1]}?dnt=1";
        }

        return null;
    }

    public static function youtubeThumbnail(?string $embedUrl): ?string
    {
        return $embedUrl && preg_match('#youtube-nocookie\.com/embed/([A-Za-z0-9_-]{11})#', $embedUrl, $m)
            ? "https://i.ytimg.com/vi/{$m[1]}/hqdefault.jpg"
            : null;
    }
}
