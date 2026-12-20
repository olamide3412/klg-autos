<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // General
            ['general.company_name', 'KLG Autos', 'general'],
            ['general.parent_brand', "KLG Limited (King Leo's Grandeur Limited)", 'general'],
            ['general.tagline', 'Quality New & Used Cars Across Nigeria', 'general'],
            ['general.website_url', 'https://klgautos.com', 'general'],
            ['general.currency', 'NGN', 'general'],
            ['general.currency_symbol', '₦', 'general'],
            ['general.public_theme', 'dark', 'general'],
            ['general.logo_url', '', 'general'],
            ['general.logo_light_url', '', 'general'],
            ['general.favicon_url', '', 'general'],
            ['general.footer_text', 'Your trusted destination for brand new, foreign used, and Nigerian used automobiles. Transparent pricing, inspected vehicles, and dedicated showroom support.', 'general'],
            ['general.developer_credit', '', 'general'],
            ['general.developer_credit_url', '', 'general'],

            // Contact
            ['contact.phone', '+234 800 000 0000', 'contact'],
            ['contact.phone_secondary', '', 'contact'],
            ['contact.whatsapp', '+234 800 000 0000', 'contact'],
            ['contact.email', 'info@klgautos.com', 'contact'],
            ['contact.address', 'Your showroom address here', 'contact'],
            ['contact.map_link', '', 'contact'],
            ['contact.map_embed', '', 'contact'],
            ['contact.hours', 'Mon–Sat: 8:00 AM – 6:00 PM', 'contact'],

            // Notifications
            ['notifications.request_emails', json_encode(['sales@klgautos.com']), 'notifications'],
            ['notifications.contact_emails', json_encode(['sales@klgautos.com']), 'notifications'],

            // Social (empty = hidden until filled)
            ['social.facebook', '', 'social'],
            ['social.instagram', '', 'social'],
            ['social.twitter', '', 'social'],
            ['social.tiktok', '', 'social'],
            ['social.youtube', '', 'social'],
            ['social.linkedin', '', 'social'],

            // About / CEO
            ['about.ceo_name', 'Name Surname', 'about'],
            ['about.ceo_title', 'CEO / MD', 'about'],
            ['about.ceo_photo', '', 'about'],
            ['about.ceo_bio', 'Dedicated to delivering quality, thoroughly inspected automobiles and a straightforward, trustworthy buying experience across Nigeria.', 'about'],

            // Homepage
            ['homepage.show_3d_section', 'true', 'homepage'],
            ['homepage.featured_3d_car_id', '', 'homepage'],
            ['homepage.featured_3d_model_url', '/models/sample-car.glb', 'homepage'],
            ['homepage.featured_3d_title', 'Explore Vehicles in Interactive 3D', 'homepage'],
            ['homepage.featured_3d_subtitle', 'Rotate, zoom, and inspect every angle right from your phone or desktop before visiting our showroom.', 'homepage'],

            // SEO
            ['seo.default_title', 'KLG Autos | Quality New & Used Cars for Sale in Nigeria', 'seo'],
            ['seo.default_description', 'Browse new, foreign used and Nigerian used cars at KLG Autos. View cars in 3D and request your preferred car today.', 'seo'],
            ['seo.default_keywords', 'cars for sale Nigeria, buy cars, used cars, foreign used cars, Nigerian used cars, new cars, car dealer, Toyota, Lexus, Mercedes', 'seo'],
            ['seo.default_og_image', '', 'seo'],
        ];

        foreach ($defaults as [$key, $value, $group]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group]
            );
        }

        Setting::clearCache();

        if (HeroSlide::count() === 0) {
            HeroSlide::create([
                'title' => 'Drive Home Quality You Can Trust',
                'subtitle' => 'Explore brand new, foreign used, and Nigerian used vehicles — inspected and ready for viewing at KLG Autos.',
                'image' => '',
                'cta_label' => 'Browse Cars',
                'cta_url' => '/cars',
                'secondary_cta_label' => 'Request a Car',
                'secondary_cta_url' => '/request-a-car',
                'sort_order' => 1,
                'is_active' => true,
            ]);
        }
    }
}
