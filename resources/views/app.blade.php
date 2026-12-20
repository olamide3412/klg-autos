<!DOCTYPE html>
<html lang="en-NG">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $publicTheme = in_array((string) setting('general.public_theme', 'dark'), ['dark', 'light'], true)
            ? (string) setting('general.public_theme', 'dark')
            : 'dark';
        $siteName = setting('general.company_name', 'KLG Autos') ?: 'KLG Autos';
    @endphp
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $publicTheme === 'light' ? '#ffffff' : '#050a30' }}">
    <meta name="format-detection" content="telephone=yes">

    @php
        $faviconUrl = setting('general.favicon_url', '');
        $defaultTitle = setting('seo.default_title', "{$siteName} | Quality New & Used Cars for Sale in Nigeria");
        $defaultDesc = setting('seo.default_description', 'Browse new, foreign used and Nigerian used cars at KLG Autos. View cars in 3D and request your preferred car today.');
        $defaultKeywords = setting('seo.default_keywords', 'cars for sale Nigeria, buy cars, used cars, foreign used cars, Nigerian used cars, new cars, car dealer, Toyota, Lexus, Mercedes');
        $defaultOg = setting('seo.default_og_image', '');

        $metaTitle = $meta['title'] ?? $defaultTitle;
        $metaDesc = $meta['description'] ?? $defaultDesc;
        $metaKeywords = $meta['keywords'] ?? $defaultKeywords;
        $metaRobots = $meta['robots'] ?? 'index, follow';
        $metaImage = $meta['image'] ?? $meta['ogImage'] ?? ($defaultOg ? (str_starts_with($defaultOg, 'http') ? $defaultOg : url($defaultOg)) : '');
        $metaType = $meta['type'] ?? $meta['ogType'] ?? 'website';
        $metaCanonical = $meta['canonical'] ?? url()->current();
        $metaJsonLd = $meta['jsonLd'] ?? [];

        try {
            $siteBaseUrl = \App\Services\Seo\JsonLdBuilder::getBaseUrl();
            $siteJsonLd = [
                \App\Services\Seo\JsonLdBuilder::website(),
                \App\Services\Seo\JsonLdBuilder::autoDealer(),
            ];
        } catch (\Throwable $e) {
            $siteBaseUrl = rtrim((string) config('app.url', url('/')), '/');
            $siteJsonLd = [];
        }
    @endphp

    <meta name="author" content="{{ $siteName }}">
    <title inertia>{{ $metaTitle }}</title>
    <meta head-key="description" name="description" content="{{ $metaDesc }}">
    <meta head-key="keywords" name="keywords" content="{{ $metaKeywords }}">
    <meta head-key="robots" name="robots" content="{{ $metaRobots }}">

    <link head-key="canonical" rel="canonical" href="{{ $metaCanonical }}">
    <link head-key="hreflang-ng" rel="alternate" hreflang="en-NG" href="{{ $metaCanonical }}">
    <link head-key="hreflang-default" rel="alternate" hreflang="x-default" href="{{ $metaCanonical }}">

    <!-- Open Graph -->
    <meta head-key="og:type" property="og:type" content="{{ $metaType }}">
    <meta head-key="og:site_name" property="og:site_name" content="{{ $siteName }}">
    <meta head-key="og:locale" property="og:locale" content="en_NG">
    <meta head-key="og:title" property="og:title" content="{{ $metaTitle }}">
    <meta head-key="og:description" property="og:description" content="{{ $metaDesc }}">
    <meta head-key="og:url" property="og:url" content="{{ $metaCanonical }}">
    @if($metaImage)
        <meta head-key="og:image" property="og:image" content="{{ $metaImage }}">
        <meta head-key="og:image:alt" property="og:image:alt" content="{{ $metaTitle }}">
    @endif

    <!-- Twitter / X Card -->
    <meta head-key="twitter:card" name="twitter:card" content="summary_large_image">
    <meta head-key="twitter:title" name="twitter:title" content="{{ $metaTitle }}">
    <meta head-key="twitter:description" name="twitter:description" content="{{ $metaDesc }}">
    @if($metaImage)
        <meta head-key="twitter:image" name="twitter:image" content="{{ $metaImage }}">
    @endif

    <!-- Sitemap discovery -->
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ $siteBaseUrl }}/sitemap.xml">

    <!-- Site-wide JSON-LD Structured Data -->
    @if(!empty($siteJsonLd))
        <script type="application/ld+json">{!! json_encode($siteJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif

    <!-- Page-specific JSON-LD Structured Data -->
    @if(!empty($metaJsonLd))
        <script head-key="page-jsonld" type="application/ld+json">{!! json_encode($metaJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif

    <!-- Icons -->
    @if($faviconUrl)
        <link rel="icon" href="{{ str_starts_with($faviconUrl, 'http') ? $faviconUrl : url($faviconUrl) }}">
        <link rel="apple-touch-icon" href="{{ str_starts_with($faviconUrl, 'http') ? $faviconUrl : url($faviconUrl) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%23050a30'/%3E%3Ctext x='50%25' y='56%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-weight='800' font-size='26' fill='%23f6c71f'%3EKLG%3C/text%3E%3C/svg%3E">
    @endif

    <!-- Fonts (Figtree + Hanken Grotesk matching KLG brand) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&family=Hanken+Grotesk:wght@600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @inertiaHead
    @routes
</head>

<body
    class="font-sans antialiased {{ $publicTheme === 'light' ? 'bg-[#f6f8fc] text-slate-800' : 'bg-obsidian text-slate-100' }}"
    data-public-theme="{{ $publicTheme }}"
>
    @inertia
</body>

</html>
