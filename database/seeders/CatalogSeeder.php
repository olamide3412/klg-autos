<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (ServiceCategory::count() === 0) {
            $cat = ServiceCategory::create([
                'name' => 'Showroom & Sales',
                'slug' => 'showroom-and-sales',
                'description' => 'Core automobile sales and customer support services at KLG Autos.',
                'icon' => 'car',
                'sort_order' => 1,
            ]);

            $services = [
                [
                    'name' => 'Car Sales',
                    'slug' => 'car-sales',
                    'summary' => 'Quality brand new, foreign used, and Nigerian used vehicles across popular makes, models, and trims.',
                    'body' => 'At KLG Autos, we stock a curated selection of brand new, foreign used (Tokunbo), and Nigerian used automobiles. Every vehicle is presented with transparent specifications, clear mileage records, and straightforward pricing in Naira so you can choose with confidence.',
                    'icon' => 'car-side',
                    'benefits' => [
                        'Brand new, foreign used, and Nigerian used options',
                        'Multiple trusted makes, models, and variants',
                        'Clear NGN pricing with no hidden surprises',
                        'Verified documentation for every vehicle',
                    ],
                    'process' => [
                        'Browse our online inventory or submit a car request',
                        'Confirm availability and review full specifications',
                        'Visit our showroom for physical inspection and viewing',
                        'Complete payment and receive your vehicle and documents',
                    ],
                    'is_featured' => true,
                    'sort_order' => 1,
                ],
                [
                    'name' => 'Car Showcase & Viewing',
                    'slug' => 'car-showcase-viewing',
                    'summary' => 'Inspect vehicles online with crisp photos and interactive 3D views, then book an in-person showroom visit.',
                    'body' => 'Preview every vehicle thoroughly before you visit. Our online showroom lets you examine high-resolution photos, detailed specifications, and interactive 3D views on supported listings. When you are ready, schedule a visit to inspect the vehicle in person with our sales team.',
                    'icon' => 'eye',
                    'benefits' => [
                        'High-resolution exterior and interior photography',
                        'Interactive 3D viewer on select vehicles',
                        'Guided in-person showroom inspections',
                        'Independent mechanic inspections welcomed',
                    ],
                    'process' => [
                        'Shortlist the vehicles that match your preferences',
                        'Inspect photos, specs, and 3D views online',
                        'Reach out via phone, WhatsApp, or the request form',
                        'Visit our showroom during opening hours to inspect in person',
                    ],
                    'is_featured' => true,
                    'sort_order' => 2,
                ],
                [
                    'name' => 'Customer Support',
                    'slug' => 'customer-support',
                    'summary' => 'Dedicated, responsive guidance from your initial enquiry through inspection and purchase.',
                    'body' => 'Our knowledgeable sales and support team is here to answer questions on vehicle history, features, availability, and documentation. Whether you know the exact model you want or are comparing options, we help make your buying experience smooth and stress-free.',
                    'icon' => 'headset',
                    'benefits' => [
                        'Direct phone and WhatsApp assistance',
                        'Prompt response to car requests and enquiries',
                        'Honest guidance comparing available vehicles',
                        'Clear handover of all purchase documentation',
                    ],
                    'process' => [
                        'Contact us by phone, WhatsApp, or our online form',
                        'Speak with a sales representative about your needs',
                        'Receive tailored recommendations from available stock',
                        'Enjoy smooth support throughout the purchase process',
                    ],
                    'is_featured' => true,
                    'sort_order' => 3,
                ],
            ];

            foreach ($services as $data) {
                Service::create(array_merge($data, [
                    'category_id' => $cat->id,
                    'is_published' => true,
                ]));
            }
        }

        if (Faq::count() === 0) {
            $faqs = [
                [
                    'category' => 'Buying Process',
                    'question' => 'What types of cars does KLG Autos sell?',
                    'answer' => 'We sell brand new, foreign used, and Nigerian used vehicles across a wide range of makes, models, and variants. You can filter our inventory by condition on the Inventory page.',
                    'sort_order' => 1,
                ],
                [
                    'category' => 'Buying Process',
                    'question' => 'How do I request a specific car?',
                    'answer' => 'If you see a car you like, click "Request this car" on its detail page to send an enquiry pre-filled with that vehicle. You can also visit the Request a Car page to share your preferred make, model, year range, condition, and budget, and our sales team will get back to you.',
                    'sort_order' => 2,
                ],
                [
                    'category' => 'Inspections',
                    'question' => 'Can I inspect a car before buying?',
                    'answer' => 'Yes. We encourage every buyer to inspect the vehicle in person at our showroom during opening hours. You are also welcome to bring your own trusted mechanic for an independent inspection.',
                    'sort_order' => 3,
                ],
                [
                    'category' => 'Payment Methods',
                    'question' => 'What payment methods do you accept?',
                    'answer' => 'We accept verified bank transfers in Nigerian Naira (NGN) and other approved direct payment methods confirmed with our sales office. Please contact our team directly for verified account details before making any transfer.',
                    'sort_order' => 4,
                ],
                [
                    'category' => 'Documentation & Warranty',
                    'question' => 'Are vehicle documents verified?',
                    'answer' => 'Yes. Every vehicle comes with verified ownership and registration/customs documentation applicable to its condition. You may review the documents during your showroom visit prior to completing payment.',
                    'sort_order' => 5,
                ],
                [
                    'category' => 'Documentation & Warranty',
                    'question' => 'Do you offer a warranty on your cars?',
                    'answer' => 'Warranty coverage depends on whether a vehicle is brand new (manufacturer warranty where applicable) or pre-owned. Our sales team will clearly explain any applicable coverage for the specific car you choose.',
                    'sort_order' => 6,
                ],
            ];

            foreach ($faqs as $faq) {
                Faq::create(array_merge($faq, ['is_published' => true]));
            }
        }
    }
}
