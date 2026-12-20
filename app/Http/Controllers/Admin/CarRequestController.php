<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CarRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\CarRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CarRequestController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['status', 'search']);

        $query = CarRequest::with('car:id,title,slug')->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('reference', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('make', 'like', $term)
                    ->orWhere('model', 'like', $term);
            });
        }

        return Inertia::render('Auth/Requests/Index', [
            'requests' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'counts' => [
                'all' => CarRequest::count(),
                'new' => CarRequest::where('status', 'new')->count(),
                'contacted' => CarRequest::where('status', 'contacted')->count(),
                'in_progress' => CarRequest::where('status', 'in_progress')->count(),
                'closed_won' => CarRequest::where('status', 'closed_won')->count(),
                'closed_lost' => CarRequest::where('status', 'closed_lost')->count(),
            ],
        ]);
    }

    public function update(Request $request, CarRequest $carRequest)
    {
        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', CarRequestStatus::values()),
            'internal_notes' => 'nullable|string|max:5000',
        ]);

        $carRequest->update($validated);

        return redirect()->back()->with('success', "Request {$carRequest->reference} updated.");
    }

    public function destroy(CarRequest $carRequest)
    {
        $carRequest->delete();

        return redirect()->back()->with('success', 'Car request deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = CarRequest::with('car:id,title')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $filename = 'klg-autos-car-requests-' . now()->format('Y-m-d') . '.csv';

        return response()->stream(function () use ($query) {
            $out = fopen('php://output', 'wb');
            fputcsv($out, [
                'Reference', 'Date', 'Status', 'Name', 'Phone', 'Email',
                'Make', 'Model', 'Year From', 'Year To', 'Condition', 'Color',
                'Budget Min (NGN)', 'Budget Max (NGN)', 'Transmission', 'Fuel Type',
                'Timeline', 'Linked Car', 'Notes', 'Internal Notes',
            ]);

            $query->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->reference,
                        $r->created_at?->toDateTimeString(),
                        $r->status,
                        $r->name,
                        $r->phone,
                        $r->email,
                        $r->make,
                        $r->model,
                        $r->year_from,
                        $r->year_to,
                        $r->condition,
                        $r->color,
                        $r->budget_min,
                        $r->budget_max,
                        $r->transmission,
                        $r->fuel_type,
                        $r->timeline,
                        $r->car?->title,
                        $r->notes,
                        $r->internal_notes,
                    ]);
                }
            });

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
