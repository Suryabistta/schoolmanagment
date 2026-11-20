<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SitemapBuilder;
use Illuminate\Http\Response;

/** /sitemap.xml and /robots.txt, generated per school and domain. */
class SeoController extends Controller
{
    public function sitemap(SitemapBuilder $builder): Response
    {
        return response()
            ->view('site.sitemap', ['entries' => $builder->entries()])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (config('seo.indexable')) {
            array_push($lines,
                'Disallow: /admin',
                'Disallow: /admissions/thank-you',
                'Disallow: /contact/thank-you',
                'Disallow: /*?q=',
                '',
                'Sitemap: '.public_url('sitemap.xml'),
            );
        } else {
            $lines[] = 'Disallow: /'; // staging and local copies stay out of search results
        }

        return self::plain($lines);
    }

    /** The platform console is never indexed. */
    public function consoleRobots(): Response
    {
        return self::plain(['User-agent: *', 'Disallow: /']);
    }

    private static function plain(array $lines): Response
    {
        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
