<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\ContactMessageNotificationMail;
use App\Models\Car;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Make;
use App\Models\Service;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function about(): Response
    {
        $baseUrl = JsonLdBuilder::getBaseUrl();
        $seo = (new SeoData(
            title: 'About Us',
            description: 'Learn about KLG Autos — part of KLG Limited — offering brand new, foreign used, and Nigerian used automobiles with transparent pricing and dedicated showroom support.',
            jsonLd: [
                JsonLdBuilder::webPage('AboutPage', 'About KLG Autos', 'Company story, mission, and leadership at KLG Autos.', $baseUrl . '/about'),
                JsonLdBuilder::breadcrumbs([
                    'Home' => $baseUrl . '/',
                    'About' => $baseUrl . '/about',
                ]),
            ]
        ))->toArray();

        return Inertia::render('About', [
            'stats' => [
                'available_cars' => Car::where('status', 'available')->count(),
                'makes_count' => Make::count(),
                'conditions_count' => 3,
            ],
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    public function services(): Response
    {
        $services = Service::published()->orderBy('sort_order')->get();
        $baseUrl = JsonLdBuilder::getBaseUrl();
        $seo = (new SeoData(
            title: 'Our Services',
            description: 'Explore KLG Autos services: brand new, foreign used, and Nigerian used car sales, online & in-person showroom viewing, and dedicated customer support.',
            jsonLd: [
                JsonLdBuilder::breadcrumbs([
                    'Home' => $baseUrl . '/',
                    'Services' => $baseUrl . '/services',
                ]),
            ]
        ))->toArray();

        return Inertia::render('Services/Index', [
            'services' => $services,
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    public function contact(): Response
    {
        $baseUrl = JsonLdBuilder::getBaseUrl();
        $seo = (new SeoData(
            title: 'Contact Us',
            description: 'Get in touch with KLG Autos by phone, WhatsApp, email, or visit our showroom.',
            jsonLd: [
                JsonLdBuilder::webPage('ContactPage', 'Contact KLG Autos', 'Contact details and enquiry form.', $baseUrl . '/contact'),
                JsonLdBuilder::breadcrumbs([
                    'Home' => $baseUrl . '/',
                    'Contact' => $baseUrl . '/contact',
                ]),
            ]
        ))->toArray();

        return Inertia::render('Contact', [
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    public function submitContact(Request $request)
    {
        // Honeypot spam trap
        if ($request->filled('website')) {
            return redirect()->back()->with('success', 'Thank you for your message!');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:160',
            'email' => 'nullable|email|max:200',
            'phone' => 'required|string|max:40',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|max:3000',
        ]);

        $msg = ContactMessage::create([
            ...$validated,
            'is_read' => false,
            'status' => 'new',
        ]);

        $recipients = notification_recipients('notifications.contact_emails');
        if (empty($recipients)) {
            $recipients = notification_recipients('notifications.request_emails');
        }

        if (! empty($recipients)) {
            try {
                Mail::to($recipients)->send(new ContactMessageNotificationMail($msg));
            } catch (\Throwable $e) {
                Log::error('Failed to send contact message notification email: ' . $e->getMessage(), [
                    'contact_message_id' => $msg->id,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Thank you for contacting KLG Autos! We will respond shortly.');
    }

    public function faq(): Response
    {
        $faqs = Faq::where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $baseUrl = JsonLdBuilder::getBaseUrl();
        $seo = (new SeoData(
            title: 'Frequently Asked Questions',
            description: 'Answers to common questions about buying a car, inspections, payment methods, documentation, and warranty at KLG Autos.',
            jsonLd: array_values(array_filter([
                $faqs->isNotEmpty() ? JsonLdBuilder::faqPage($faqs) : null,
                JsonLdBuilder::breadcrumbs([
                    'Home' => $baseUrl . '/',
                    'FAQ' => $baseUrl . '/faq',
                ]),
            ]))
        ))->toArray();

        return Inertia::render('FAQ', [
            'faqs' => $faqs,
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    public function legal(string $slug): Response
    {
        $isPrivacy = $slug === 'privacy-policy';
        $title = $isPrivacy ? 'Privacy Policy' : 'Terms of Use';
        $baseUrl = JsonLdBuilder::getBaseUrl();

        $seo = (new SeoData(
            title: $title,
            description: "{$title} for KLG Autos ({$baseUrl}).",
            jsonLd: [
                JsonLdBuilder::breadcrumbs([
                    'Home' => $baseUrl . '/',
                    $title => $baseUrl . '/' . $slug,
                ]),
            ]
        ))->toArray();

        return Inertia::render('Legal/Show', [
            'slug' => $slug,
            'title' => $title,
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }
}
