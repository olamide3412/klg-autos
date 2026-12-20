<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\CarRequestConfirmationMail;
use App\Mail\CarRequestNotificationMail;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarRequest;
use App\Models\Make;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class CarRequestController extends Controller
{
    public function create(Request $request): Response
    {
        $selectedCar = null;
        if ($request->filled('car')) {
            $selectedCar = Car::with(['make:id,name', 'carModel:id,name', 'images'])
                ->where('slug', $request->string('car'))
                ->first();
        }

        $baseUrl = JsonLdBuilder::getBaseUrl();
        $seo = (new SeoData(
            title: 'Request a Car',
            description: 'Tell KLG Autos the exact make, model, year, condition, and budget you are looking for. Our sales team will get back to you promptly.',
            jsonLd: [
                JsonLdBuilder::breadcrumbs([
                    'Home' => $baseUrl . '/',
                    'Request a Car' => $baseUrl . '/request-a-car',
                ]),
            ]
        ))->toArray();

        return Inertia::render('Requests/Create', [
            'selectedCar' => $selectedCar,
            'makes' => Make::orderBy('name')->get(['id', 'name']),
            'models' => CarModel::orderBy('name')->get(['id', 'make_id', 'name']),
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    public function store(Request $request)
    {
        // Honeypot spam trap
        if ($request->filled('website')) {
            return redirect()->back()->with('success', 'Thank you! Your request has been submitted.');
        }

        $validated = $request->validate([
            'car_id' => 'nullable|exists:cars,id',
            'name' => 'required|string|max:160',
            'email' => 'nullable|email|max:200',
            'phone' => 'required|string|max:40',
            'make' => 'required|string|max:100',
            'model' => 'required|string|max:120',
            'year_from' => 'nullable|integer|min:1950|max:' . (date('Y') + 2),
            'year_to' => 'nullable|integer|min:1950|max:' . (date('Y') + 2),
            'color' => 'nullable|string|max:100',
            'condition' => 'required|in:new,foreign_used,nigerian_used,any',
            'budget_min' => 'nullable|integer|min:0',
            'budget_max' => 'nullable|integer|min:0',
            'transmission' => 'nullable|string|max:40',
            'fuel_type' => 'nullable|string|max:40',
            'timeline' => 'required|in:asap,within_1_month,flexible',
            'notes' => 'nullable|string|max:2000',
        ]);

        if (! empty($validated['year_from']) && ! empty($validated['year_to']) && $validated['year_to'] < $validated['year_from']) {
            return back()->withErrors(['year_to' => 'End year must be greater than or equal to start year.'])->withInput();
        }

        if (! empty($validated['budget_min']) && ! empty($validated['budget_max']) && $validated['budget_max'] < $validated['budget_min']) {
            return back()->withErrors(['budget_max' => 'Maximum budget must be greater than or equal to minimum budget.'])->withInput();
        }

        $carRequest = CarRequest::create([
            ...$validated,
            'status' => 'new',
        ]);

        // Send notification to ALL configured recipients (synchronous for shared hosting)
        $recipients = notification_recipients('notifications.request_emails');
        if (! empty($recipients)) {
            try {
                Mail::to($recipients)->send(new CarRequestNotificationMail($carRequest));
            } catch (\Throwable $e) {
                Log::error('Failed to send car request notification email: ' . $e->getMessage(), [
                    'car_request_id' => $carRequest->id,
                    'recipients' => $recipients,
                ]);
            }
        }

        // Send confirmation email to customer if email provided
        if (! empty($carRequest->email)) {
            try {
                Mail::to($carRequest->email)->send(new CarRequestConfirmationMail($carRequest));
            } catch (\Throwable $e) {
                Log::error('Failed to send car request confirmation email: ' . $e->getMessage(), [
                    'car_request_id' => $carRequest->id,
                    'email' => $carRequest->email,
                ]);
            }
        }

        $waMessage = "Hello KLG Autos, I just submitted a car request ({$carRequest->reference}) for a {$carRequest->make} {$carRequest->model}. My name is {$carRequest->name}.";
        $whatsappLink = whatsapp_url((string) setting('contact.whatsapp'), $waMessage);

        return redirect()->back()
            ->with('success', "Your car request ({$carRequest->reference}) has been received! Our sales team will contact you shortly.")
            ->with('request_reference', $carRequest->reference)
            ->with('whatsapp_link', $whatsappLink);
    }
}
