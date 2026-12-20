<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Car;
use App\Services\Seo\JsonLdBuilder;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $baseUrl = JsonLdBuilder::getBaseUrl();
        $urls = [
            ['loc' => $baseUrl . '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $baseUrl . '/cars', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $baseUrl . '/request-a-car', 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/services', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/about', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/faq', 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/privacy-policy', 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => $baseUrl . '/terms', 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        $cars = Car::where('status', '!=', 'sold')->orderByDesc('updated_at')->get(['slug', 'updated_at']);
        foreach ($cars as $car) {
            $urls[] = [
                'loc' => $baseUrl . '/cars/' . $car->slug,
                'lastmod' => $car->updated_at?->toAtomString(),
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        $posts = BlogPost::where('status', 'published')->orderByDesc('published_at')->get(['slug', 'updated_at']);
        if ($posts->isNotEmpty()) {
            $urls[] = ['loc' => $baseUrl . '/blog', 'priority' => '0.6', 'changefreq' => 'weekly'];
            foreach ($posts as $post) {
                $urls[] = [
                    'loc' => $baseUrl . '/blog/' . $post->slug,
                    'lastmod' => $post->updated_at?->toAtomString(),
                    'priority' => '0.6',
                    'changefreq' => 'monthly',
                ];
            }
        }

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $baseUrl = JsonLdBuilder::getBaseUrl();
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin/',
            'Disallow: /dashboard',
            'Disallow: /login',
            '',
            "Sitemap: {$baseUrl}/sitemap.xml",
            '',
        ]);

        return response($content, 200)->header('Content-Type', 'text/plain');
    }
}
