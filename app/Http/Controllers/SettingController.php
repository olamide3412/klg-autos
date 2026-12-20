<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\HeroSlide;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        $carsWith3d = Car::whereNotNull('model_3d_path')
            ->where('model_3d_path', '!=', '')
            ->orderByDesc('id')
            ->get(['id', 'title', 'slug', 'model_3d_path']);

        return Inertia::render('Auth/Settings', [
            'settings' => [
                'general' => [
                    'company_name' => (string) setting('general.company_name', 'KLG Autos'),
                    'parent_brand' => (string) setting('general.parent_brand', "KLG Limited (King Leo's Grandeur Limited)"),
                    'tagline' => (string) setting('general.tagline', 'Quality New & Used Cars Across Nigeria'),
                    'website_url' => (string) setting('general.website_url', 'https://klgautos.com'),
                    'currency' => (string) setting('general.currency', 'NGN'),
                    'currency_symbol' => (string) setting('general.currency_symbol', '₦'),
                    'public_theme' => in_array((string) setting('general.public_theme', 'dark'), ['dark', 'light'], true)
                        ? (string) setting('general.public_theme', 'dark')
                        : 'dark',
                    'logo_url' => (string) setting('general.logo_url', ''),
                    'logo_light_url' => (string) setting('general.logo_light_url', ''),
                    'favicon_url' => (string) setting('general.favicon_url', ''),
                    'footer_text' => (string) setting('general.footer_text', ''),
                    'developer_credit' => (string) setting('general.developer_credit', ''),
                    'developer_credit_url' => (string) setting('general.developer_credit_url', ''),
                ],
                'contact' => [
                    'phone' => (string) setting('contact.phone', '+234 800 000 0000'),
                    'phone_secondary' => (string) setting('contact.phone_secondary', ''),
                    'whatsapp' => (string) setting('contact.whatsapp', '+234 800 000 0000'),
                    'email' => (string) setting('contact.email', 'info@klgautos.com'),
                    'address' => (string) setting('contact.address', 'Your showroom address here'),
                    'map_link' => (string) setting('contact.map_link', ''),
                    'map_embed' => (string) setting('contact.map_embed', ''),
                    'hours' => (string) setting('contact.hours', 'Mon–Sat: 8:00 AM – 6:00 PM'),
                ],
                'notifications' => [
                    'request_emails' => Setting::getArray('notifications.request_emails', ['sales@klgautos.com']),
                    'contact_emails' => Setting::getArray('notifications.contact_emails', ['sales@klgautos.com']),
                ],
                'social' => [
                    'facebook' => (string) setting('social.facebook', ''),
                    'instagram' => (string) setting('social.instagram', ''),
                    'twitter' => (string) setting('social.twitter', ''),
                    'tiktok' => (string) setting('social.tiktok', ''),
                    'youtube' => (string) setting('social.youtube', ''),
                    'linkedin' => (string) setting('social.linkedin', ''),
                ],
                'about' => [
                    'ceo_name' => (string) setting('about.ceo_name', 'Name Surname'),
                    'ceo_title' => (string) setting('about.ceo_title', 'CEO / MD'),
                    'ceo_photo' => (string) setting('about.ceo_photo', ''),
                    'ceo_bio' => (string) setting('about.ceo_bio', ''),
                ],
                'homepage' => [
                    'show_3d_section' => Setting::getBool('homepage.show_3d_section', true),
                    'featured_3d_car_id' => (string) setting('homepage.featured_3d_car_id', ''),
                    'featured_3d_model_url' => (string) setting('homepage.featured_3d_model_url', '/models/sample-car.glb'),
                    'featured_3d_title' => (string) setting('homepage.featured_3d_title', 'Explore Vehicles in Interactive 3D'),
                    'featured_3d_subtitle' => (string) setting('homepage.featured_3d_subtitle', ''),
                ],
                'seo' => [
                    'default_title' => (string) setting('seo.default_title', 'KLG Autos | Quality New & Used Cars for Sale in Nigeria'),
                    'default_description' => (string) setting('seo.default_description', ''),
                    'default_keywords' => (string) setting('seo.default_keywords', ''),
                    'default_og_image' => (string) setting('seo.default_og_image', ''),
                ],
            ],
            'heroSlides' => HeroSlide::orderBy('sort_order')->orderBy('id')->get(),
            'carsWith3d' => $carsWith3d,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'general.company_name' => 'nullable|string|max:160',
            'general.parent_brand' => 'nullable|string|max:200',
            'general.tagline' => 'nullable|string|max:255',
            'general.website_url' => 'nullable|url|max:255',
            'general.currency' => 'nullable|string|max:10',
            'general.currency_symbol' => 'nullable|string|max:10',
            'general.public_theme' => 'nullable|in:dark,light',
            'general.logo_url' => 'nullable|string|max:500',
            'general.logo_light_url' => 'nullable|string|max:500',
            'general.favicon_url' => 'nullable|string|max:500',
            'general.footer_text' => 'nullable|string|max:600',
            'general.developer_credit' => 'nullable|string|max:160',
            'general.developer_credit_url' => 'nullable|url|max:255',

            'contact.phone' => 'nullable|string|max:60',
            'contact.phone_secondary' => 'nullable|string|max:60',
            'contact.whatsapp' => 'nullable|string|max:60',
            'contact.email' => 'nullable|email|max:200',
            'contact.address' => 'nullable|string|max:500',
            'contact.map_link' => 'nullable|url|max:1000',
            'contact.map_embed' => 'nullable|string|max:2000',
            'contact.hours' => 'nullable|string|max:255',

            'notifications.request_emails' => 'nullable|array',
            'notifications.request_emails.*' => 'required|email|max:200',
            'notifications.contact_emails' => 'nullable|array',
            'notifications.contact_emails.*' => 'required|email|max:200',

            'social.facebook' => 'nullable|url|max:300',
            'social.instagram' => 'nullable|url|max:300',
            'social.twitter' => 'nullable|url|max:300',
            'social.tiktok' => 'nullable|url|max:300',
            'social.youtube' => 'nullable|url|max:300',
            'social.linkedin' => 'nullable|url|max:300',

            'about.ceo_name' => 'nullable|string|max:160',
            'about.ceo_title' => 'nullable|string|max:160',
            'about.ceo_photo' => 'nullable|string|max:500',
            'about.ceo_bio' => 'nullable|string|max:2000',

            'homepage.show_3d_section' => 'nullable|boolean',
            'homepage.featured_3d_car_id' => 'nullable|string|max:20',
            'homepage.featured_3d_model_url' => 'nullable|string|max:500',
            'homepage.featured_3d_title' => 'nullable|string|max:200',
            'homepage.featured_3d_subtitle' => 'nullable|string|max:500',

            'seo.default_title' => 'nullable|string|max:160',
            'seo.default_description' => 'nullable|string|max:320',
            'seo.default_keywords' => 'nullable|string|max:500',
            'seo.default_og_image' => 'nullable|string|max:500',
        ]);

        foreach (['general', 'contact', 'social', 'about', 'seo'] as $group) {
            if (! isset($validated[$group])) {
                continue;
            }
            foreach ($validated[$group] as $field => $val) {
                $clean = trim((string) ($val ?? ''));
                if ($group === 'general' && $field === 'company_name' && $clean === '') {
                    $clean = 'KLG Autos';
                }
                if ($group === 'general' && $field === 'currency' && $clean === '') {
                    $clean = 'NGN';
                }
                if ($group === 'general' && $field === 'currency_symbol' && $clean === '') {
                    $clean = '₦';
                }
                if ($group === 'general' && $field === 'public_theme' && ! in_array($clean, ['dark', 'light'], true)) {
                    $clean = 'dark';
                }
                Setting::set("{$group}.{$field}", $clean, $group);
            }
        }

        if (isset($validated['notifications'])) {
            foreach (['request_emails', 'contact_emails'] as $listKey) {
                if (array_key_exists($listKey, $validated['notifications'])) {
                    $emails = array_values(array_unique(array_map(
                        fn ($e) => strtolower(trim((string) $e)),
                        $validated['notifications'][$listKey] ?? []
                    )));
                    Setting::set("notifications.{$listKey}", $emails, 'notifications');
                }
            }
        }

        if (isset($validated['homepage'])) {
            $hp = $validated['homepage'];
            if (array_key_exists('show_3d_section', $hp)) {
                Setting::set('homepage.show_3d_section', (bool) $hp['show_3d_section'], 'homepage');
            }
            foreach (['featured_3d_car_id', 'featured_3d_model_url', 'featured_3d_title', 'featured_3d_subtitle'] as $field) {
                if (array_key_exists($field, $hp)) {
                    Setting::set("homepage.{$field}", trim((string) ($hp[$field] ?? '')), 'homepage');
                }
            }
        }

        Setting::clearCache();

        return redirect()->back()->with('success', 'Settings saved and cache refreshed.');
    }

    public function storeSlide(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'subtitle' => 'nullable|string|max:320',
            'image' => 'nullable|string|max:500',
            'cta_label' => 'nullable|string|max:60',
            'cta_url' => 'nullable|string|max:255',
            'secondary_cta_label' => 'nullable|string|max:60',
            'secondary_cta_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        HeroSlide::create([
            ...$validated,
            'sort_order' => $validated['sort_order'] ?? (HeroSlide::max('sort_order') + 1),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->back()->with('success', 'Hero slide added.');
    }

    public function updateSlide(Request $request, HeroSlide $slide)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'subtitle' => 'nullable|string|max:320',
            'image' => 'nullable|string|max:500',
            'cta_label' => 'nullable|string|max:60',
            'cta_url' => 'nullable|string|max:255',
            'secondary_cta_label' => 'nullable|string|max:60',
            'secondary_cta_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $slide->update([
            ...$validated,
            'is_active' => $validated['is_active'] ?? false,
        ]);

        return redirect()->back()->with('success', 'Hero slide updated.');
    }

    public function destroySlide(HeroSlide $slide)
    {
        $slide->delete();

        return redirect()->back()->with('success', 'Hero slide deleted.');
    }
}
