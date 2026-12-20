<?php

namespace App\Services\Seo;

use App\Models\Car;
use Illuminate\Support\Collection;

class JsonLdBuilder
{
    public static function getBaseUrl(): string
    {
        $configured = trim((string) setting('general.website_url', ''));

        return rtrim($configured ?: (string) config('app.url', url('/')), '/');
    }

    public static function website(): array
    {
        $baseUrl = self::getBaseUrl();
        $name = (string) (setting('general.company_name', 'KLG Autos') ?: 'KLG Autos');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $name,
            'url' => $baseUrl,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $baseUrl . '/cars?search={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    public static function autoDealer(): array
    {
        $baseUrl = self::getBaseUrl();
        $name = (string) (setting('general.company_name', 'KLG Autos') ?: 'KLG Autos');
        $phone = normalize_ng_phone((string) setting('contact.phone', '+234 800 000 0000'));
        $email = (string) setting('contact.email', 'info@klgautos.com');
        $address = (string) setting('contact.address', 'Your showroom address here');
        $logo = (string) (setting('general.logo_url', '') ?: setting('general.logo_light_url', ''));
        $socials = array_values(array_filter([
            setting('social.facebook', ''),
            setting('social.instagram', ''),
            setting('social.twitter', ''),
            setting('social.tiktok', ''),
            setting('social.youtube', ''),
            setting('social.linkedin', ''),
        ], fn ($u) => ! empty(trim((string) $u))));

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'AutoDealer',
            'name' => $name,
            'url' => $baseUrl,
            'telephone' => $phone,
            'email' => $email,
            'priceRange' => '₦₦₦',
            'currenciesAccepted' => 'NGN',
            'areaServed' => 'Nigeria',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $address,
                'addressCountry' => 'NG',
            ],
        ];

        if ($logo) {
            $data['logo'] = str_starts_with($logo, 'http') ? $logo : $baseUrl . '/' . ltrim($logo, '/');
        }
        if (! empty($socials)) {
            $data['sameAs'] = $socials;
        }

        return $data;
    }

    public static function vehicle(Car $car): array
    {
        $baseUrl = self::getBaseUrl();
        $url = $baseUrl . '/cars/' . $car->slug;
        $images = $car->images->map(fn ($img) => str_starts_with($img->path, 'http') ? $img->path : $baseUrl . '/' . ltrim($img->path, '/'))->values()->all();

        $conditionMap = [
            'new' => 'https://schema.org/NewCondition',
            'foreign_used' => 'https://schema.org/UsedCondition',
            'nigerian_used' => 'https://schema.org/UsedCondition',
        ];

        $availabilityMap = [
            'available' => 'https://schema.org/InStock',
            'reserved' => 'https://schema.org/LimitedAvailability',
            'sold' => 'https://schema.org/SoldOut',
        ];

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            'name' => $car->title,
            'url' => $url,
            'vehicleModelDate' => (string) $car->year,
            'itemCondition' => $conditionMap[$car->condition] ?? 'https://schema.org/UsedCondition',
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => 'NGN',
                'price' => (float) $car->price,
                'availability' => $availabilityMap[$car->status] ?? 'https://schema.org/InStock',
            ],
        ];

        if ($car->make) {
            $data['brand'] = ['@type' => 'Brand', 'name' => $car->make->name];
        }
        if ($car->carModel) {
            $data['model'] = $car->carModel->name;
        }
        if ($car->variant) {
            $data['vehicleConfiguration'] = $car->variant;
        }
        if ($car->body_type) {
            $data['bodyType'] = $car->body_type;
        }
        if ($car->fuel_type) {
            $data['fuelType'] = $car->fuel_type;
        }
        if ($car->transmission) {
            $data['vehicleTransmission'] = $car->transmission;
        }
        if ($car->exterior_color) {
            $data['color'] = $car->exterior_color;
        }
        if ($car->mileage !== null) {
            $data['mileageFromOdometer'] = [
                '@type' => 'QuantitativeValue',
                'value' => (int) $car->mileage,
                'unitCode' => 'KMT',
            ];
        }
        if ($car->vin) {
            $data['vehicleIdentificationNumber'] = $car->vin;
        }
        if ($car->description) {
            $data['description'] = strip_tags($car->description);
        }
        if (! empty($images)) {
            $data['image'] = $images;
        }

        return $data;
    }

    public static function webPage(string $type, string $name, string $description, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => $type,
            'name' => $name,
            'description' => $description,
            'url' => $url,
        ];
    }

    /**
     * @param  array<string, string>  $items  Label => URL
     */
    public static function breadcrumbs(array $items): array
    {
        $list = [];
        $position = 1;
        foreach ($items as $name => $url) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $name,
                'item' => $url,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    public static function faqPage(Collection $faqs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($faq) => [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags((string) $faq->answer),
                ],
            ])->values()->all(),
        ];
    }
}
