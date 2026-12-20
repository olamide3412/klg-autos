<?php

namespace App\Services\Seo;

use Illuminate\Support\Str;

class SeoData
{
    public string $title;

    public string $description;

    public string $canonical;

    public string $robots;

    public string $ogImage;

    public string $ogType;

    public array $jsonLd;

    public array $breadcrumbs;

    public string $keywords;

    public function __construct(
        string $title = '',
        string $description = '',
        string $canonical = '',
        string $robots = 'index, follow',
        ?string $ogImage = null,
        string $ogType = 'website',
        array $jsonLd = [],
        array $breadcrumbs = [],
        ?string $keywords = null
    ) {
        $company = (string) (setting('general.company_name', 'KLG Autos') ?: 'KLG Autos');
        $defaultTitle = (string) setting('seo.default_title', "{$company} | Quality New & Used Cars for Sale in Nigeria");
        $defaultDesc = (string) setting('seo.default_description', 'Browse new, foreign used and Nigerian used cars at KLG Autos. View cars in 3D and request your preferred car today.');
        $defaultKeywords = (string) setting('seo.default_keywords', 'cars for sale Nigeria, buy cars, used cars, foreign used cars, Nigerian used cars, new cars, car dealer, Toyota, Lexus, Mercedes');
        $defaultOg = (string) setting('seo.default_og_image', '');

        $this->title = $title
            ? (str_contains($title, $company) ? $title : "{$title} | {$company}")
            : $defaultTitle;

        $rawDesc = trim($description ?: $defaultDesc);
        $this->description = Str::limit(preg_replace('/\s+/', ' ', strip_tags($rawDesc)), 160, '…');

        $baseUrl = JsonLdBuilder::getBaseUrl();
        if ($canonical) {
            $this->canonical = $canonical;
        } else {
            $path = '/' . ltrim(request()->path(), '/');
            $this->canonical = $path === '/' ? $baseUrl . '/' : $baseUrl . $path;
        }

        $this->robots = $robots;
        $rawOg = $ogImage ?: $defaultOg;
        $this->ogImage = $rawOg
            ? (str_starts_with($rawOg, 'http') ? $rawOg : $baseUrl . '/' . ltrim($rawOg, '/'))
            : '';
        $this->ogType = $ogType;
        $this->jsonLd = $jsonLd;
        $this->breadcrumbs = $breadcrumbs;
        $this->keywords = $keywords ? "{$keywords}, {$defaultKeywords}" : $defaultKeywords;
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'canonical' => $this->canonical,
            'robots' => $this->robots,
            'ogImage' => $this->ogImage,
            'image' => $this->ogImage,
            'ogType' => $this->ogType,
            'type' => $this->ogType,
            'jsonLd' => $this->jsonLd,
            'breadcrumbs' => $this->breadcrumbs,
            'keywords' => $this->keywords,
        ];
    }
}
