<?php

namespace App\Support;

use App\Models\Event;
use App\Models\NewsArticle;
use App\Services\MediaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * schema.org data for Google rich results. Every URL is absolute on the school's primary domain.
 * Dates are ISO 8601 with the Nepal offset (+05:45), which Google requires for events.
 */
class StructuredData
{
    public static function school(array $site, Collection $socialLinks): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'School',
            '@id' => public_url('/').'#school',
            'name' => $site['school_name'],
            'alternateName' => $site['school_name_np'] ?: null,
            'description' => $site['description'] ?: null,
            'url' => public_url('/'),
            'logo' => public_url(MediaService::url($site['logo'])),
            'image' => public_url(MediaService::url($site['share_image'] ?: $site['logo'])),
            'telephone' => $site['phone'] ?: null,
            'email' => $site['email'] ?: null,
            'foundingDate' => $site['established_year'] ? (string) $site['established_year'] : null,
            'address' => $site['address'] ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $site['address'],
                'addressCountry' => 'NP',
            ] : null,
            'sameAs' => $socialLinks->pluck('url')->values()->all() ?: null,
        ]);
    }

    public static function article(NewsArticle $article, array $site): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => Str::limit($article->title, 110, ''),
            'description' => $article->seo_description ?: $article->excerpt,
            'image' => ($image = public_url($article->imageUrl())) ? [$image] : null,
            'datePublished' => $article->published_at?->toIso8601String(),
            'dateModified' => $article->updated_at?->toIso8601String(),
            'mainEntityOfPage' => public_url(route('news.show', $article, false)),
            'author' => ['@type' => 'Organization', 'name' => $site['school_name'], 'url' => public_url('/')],
            'publisher' => self::publisher($site),
        ]);
    }

    public static function event(Event $event, array $site): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'description' => Str::limit(trim(strip_tags((string) $event->description)), 300) ?: null,
            'image' => ($image = public_url($event->imageUrl())) ? [$image] : null,
            'startDate' => $event->starts_at?->toIso8601String(),
            'endDate' => $event->ends_at?->toIso8601String(),
            'eventStatus' => 'https://schema.org/'.($event->is_cancelled ? 'EventCancelled' : 'EventScheduled'),
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => array_filter([
                '@type' => 'Place',
                'name' => $event->location ?: $site['school_name'],
                'address' => array_filter([
                    '@type' => 'PostalAddress',
                    'streetAddress' => $site['address'] ?: null,
                    'addressCountry' => 'NP',
                ]),
            ]),
            'organizer' => ['@type' => 'Organization', 'name' => $site['school_name'], 'url' => public_url('/')],
            'url' => public_url(route('events.show', $event, false)),
        ]);
    }

    /** @param  array<int, array{label: string, url: string}>  $crumbs  trail after "Home" */
    public static function breadcrumbs(array $crumbs): array
    {
        $items = [['label' => __('Home'), 'url' => '/'], ...$crumbs];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $c, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c['label'],
                'item' => public_url(parse_url($c['url'], PHP_URL_PATH) ?: '/'),
            ], $items, array_keys($items)),
        ];
    }

    private static function publisher(array $site): array
    {
        return array_filter([
            '@type' => 'Organization',
            'name' => $site['school_name'],
            'logo' => ($logo = public_url(MediaService::url($site['logo']))) ? ['@type' => 'ImageObject', 'url' => $logo] : null,
        ]);
    }
}
