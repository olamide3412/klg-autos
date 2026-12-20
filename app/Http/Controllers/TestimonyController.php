<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Testimony;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class TestimonyController extends Controller
{
    // ─── Public Routes ────────────────────────────────────────────────────────

    public function publicIndex()
    {
        $testimonials = Testimony::approved()->paginate(12);
        $hasItems = $testimonials->total() > 0;
        $breadcrumbs = [
            'Home' => url('/'),
            'Client Reviews' => url('/testimonials'),
        ];
        $seo = (new SeoData(
            title: 'Client Reviews',
            description: 'Read verified customer reviews or share your feedback with KLG Autos.',
            robots: $hasItems ? 'index, follow' : 'noindex, follow',
            jsonLd: [
                JsonLdBuilder::breadcrumbs($breadcrumbs),
            ],
            breadcrumbs: $breadcrumbs
        ))->toArray();

        return Inertia::render('Testimonials', [
            'testimonials' => $testimonials,
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    public function publicStore(Request $request)
    {
        // Honeypot spam trap
        if ($request->filled('b_field')) {
            return redirect()->back()->with('success', 'Thank you! Your review has been submitted and is awaiting approval.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'occupation' => 'nullable|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|min:20|max:1000',
        ]);

        $testimony = Testimony::create([
            ...$validated,
            'status' => 'pending',
        ]);

        $notifyTo = trim((string) Setting::get('notification_email', Setting::get('email', '')));
        if ($notifyTo !== '') {
            try {
                $body = "A new client review is awaiting approval:\n\n"
                    . "Name: {$testimony->name}\n"
                    . "Rating: {$testimony->rating}/5\n"
                    . "Treatment / Role: " . ($testimony->occupation ?: 'Not specified') . "\n\n"
                    . "Review:\n{$testimony->message}\n\n"
                    . "Review in admin: " . url('/admin/testimonials') . "\n";

                Mail::raw($body, function ($mail) use ($notifyTo, $testimony) {
                    $mail->to($notifyTo)
                        ->subject("New Client Review Pending Approval ({$testimony->rating}/5)");
                });
            } catch (\Throwable $e) {
                Log::warning('Testimonial notification email failed: ' . $e->getMessage());
            }
        }

        return redirect()->back()->with('success', 'Thank you! Your review has been submitted and is awaiting approval.');
    }

    // ─── Admin Routes ─────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = Testimony::latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return Inertia::render('Auth/Testimonials/Index', [
            'testimonials' => $query->paginate(20)->withQueryString(),
            'filters' => $request->only(['status']),
            'counts' => [
                'pending' => Testimony::pending()->count(),
                'approved' => Testimony::approved()->count(),
                'rejected' => Testimony::where('status', 'rejected')->count(),
                'all' => Testimony::count(),
            ],
        ]);
    }

    public function approve(Testimony $testimony)
    {
        $testimony->update(['status' => 'approved']);
        return redirect()->back()->with('message', 'Review approved and published.');
    }

    public function reject(Testimony $testimony)
    {
        $testimony->update(['status' => 'rejected']);
        return redirect()->back()->with('message', 'Review rejected and hidden from public view.');
    }

    public function destroy(Testimony $testimony)
    {
        $testimony->delete();
        return redirect()->back()->with('message', 'Review deleted.');
    }
}
