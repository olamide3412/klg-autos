<?php

namespace App\Http\Middleware;

use App\Enums\RoleEnums;
use App\Models\BlogPost;
use App\Models\Testimony;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => function () {
                    $user = Auth::guard('web')->user();
                    if (! $user) {
                        return null;
                    }

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role,
                        'is_admin' => in_array($user->role, [
                            RoleEnums::Administrator->value,
                            RoleEnums::SuperAdministrator->value,
                        ], true),
                    ];
                },
                'check' => fn () => Auth::guard('web')->check(),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'message' => fn () => $request->session()->get('message'),
                'warning' => fn () => $request->session()->get('warning'),
                'whatsapp_link' => fn () => $request->session()->get('whatsapp_link'),
                'request_reference' => fn () => $request->session()->get('request_reference'),
            ],
            'site' => function () {
                $phone = (string) setting('contact.phone', '+234 800 000 0000');
                $phoneSecondary = (string) setting('contact.phone_secondary', '');
                $whatsapp = (string) setting('contact.whatsapp', '+234 800 000 0000');
                $rawLogo = (string) setting('general.logo_url', '');
                $rawLogoLight = (string) setting('general.logo_light_url', '');
                $rawFavicon = (string) setting('general.favicon_url', '');

                $toUrl = fn (string $path) => $path !== ''
                    ? (str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : '/' . $path)
                    : '';

                $socials = array_values(array_filter([
                    ['key' => 'facebook', 'label' => 'Facebook', 'icon' => 'facebook', 'url' => (string) setting('social.facebook', '')],
                    ['key' => 'instagram', 'label' => 'Instagram', 'icon' => 'instagram', 'url' => (string) setting('social.instagram', '')],
                    ['key' => 'twitter', 'label' => 'X (Twitter)', 'icon' => 'x-twitter', 'url' => (string) setting('social.twitter', '')],
                    ['key' => 'tiktok', 'label' => 'TikTok', 'icon' => 'tiktok', 'url' => (string) setting('social.tiktok', '')],
                    ['key' => 'youtube', 'label' => 'YouTube', 'icon' => 'youtube', 'url' => (string) setting('social.youtube', '')],
                    ['key' => 'linkedin', 'label' => 'LinkedIn', 'icon' => 'linkedin', 'url' => (string) setting('social.linkedin', '')],
                ], fn ($item) => trim($item['url']) !== ''));

                return [
                    'name' => (string) (setting('general.company_name', 'KLG Autos') ?: 'KLG Autos'),
                    'parent_brand' => (string) setting('general.parent_brand', "KLG Limited (King Leo's Grandeur Limited)"),
                    'tagline' => (string) setting('general.tagline', 'Quality New & Used Cars Across Nigeria'),
                    'currency' => (string) setting('general.currency', 'NGN'),
                    'currency_symbol' => (string) setting('general.currency_symbol', '₦'),
                    'public_theme' => in_array((string) setting('general.public_theme', 'dark'), ['dark', 'light'], true)
                        ? (string) setting('general.public_theme', 'dark')
                        : 'dark',
                    'logo_url' => $toUrl($rawLogo),
                    'logo_light_url' => $toUrl($rawLogoLight),
                    'favicon_url' => $toUrl($rawFavicon),
                    'footer_text' => (string) setting('general.footer_text', 'Trusted destination for brand new, foreign used, and Nigerian used automobiles.'),
                    'developer_credit' => (string) setting('general.developer_credit', ''),
                    'developer_credit_url' => (string) setting('general.developer_credit_url', ''),
                    'phone' => $phone,
                    'phone_secondary' => $phoneSecondary,
                    'phone_international' => normalize_ng_phone($phone),
                    'whatsapp' => $whatsapp,
                    'whatsapp_digits' => preg_replace('/[^\d]/', '', normalize_ng_phone($whatsapp ?: $phone ?: '+2348000000000')),
                    'email' => (string) setting('contact.email', 'info@klgautos.com'),
                    'address' => (string) setting('contact.address', 'Your showroom address here'),
                    'map_link' => (string) setting('contact.map_link', ''),
                    'map_embed' => (string) setting('contact.map_embed', ''),
                    'hours' => (string) setting('contact.hours', 'Mon–Sat: 8:00 AM – 6:00 PM'),
                    'socials' => $socials,
                    'ceo' => [
                        'name' => (string) setting('about.ceo_name', 'Name Surname'),
                        'title' => (string) setting('about.ceo_title', 'CEO / Managing Director'),
                        'photo' => $toUrl((string) setting('about.ceo_photo', '')),
                        'bio' => (string) setting('about.ceo_bio', 'Dedicated to delivering quality, inspected vehicles and a transparent buying experience for every driver in Nigeria.'),
                    ],
                    'seo' => [
                        'default_title' => (string) setting('seo.default_title', 'KLG Autos | Quality New & Used Cars for Sale in Nigeria'),
                        'default_description' => (string) setting('seo.default_description', 'Browse new, foreign used and Nigerian used cars at KLG Autos. View cars in 3D and request your preferred car today.'),
                        'default_keywords' => (string) setting('seo.default_keywords', 'cars for sale Nigeria, buy cars, used cars, foreign used cars, Nigerian used cars, new cars, car dealer, Toyota, Lexus, Mercedes'),
                        'default_og_image' => $toUrl((string) setting('seo.default_og_image', '')),
                    ],
                ];
            },
            'nav' => [
                'has_blog_posts' => function () {
                    try {
                        return Schema::hasTable('blog_posts') && BlogPost::where('status', 'published')->exists();
                    } catch (\Throwable $e) {
                        return false;
                    }
                },
                'has_testimonials' => function () {
                    try {
                        return Schema::hasTable('testimonials') && Testimony::where('status', 'approved')->exists();
                    } catch (\Throwable $e) {
                        return false;
                    }
                },
            ],
            'csrf_token' => csrf_token(),
            'turnstileSiteKey' => config('services.turnstile.site_key'),
        ];
    }
}
