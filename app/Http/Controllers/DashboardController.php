<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\CarRequest;
use App\Models\ContactMessage;
use App\Models\Make;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $views7d = 0;
        if (Schema::hasTable('page_visit_stats')) {
            $views7d = (int) DB::table('page_visit_stats')
                ->where('portal', 'public')
                ->where('visit_date', '>=', now()->subDays(6)->toDateString())
                ->sum('visits_count');
        }

        return Inertia::render('Auth/Dashboard', [
            'stats' => [
                'total_cars' => Car::count(),
                'available_cars' => Car::where('status', 'available')->count(),
                'new_requests' => CarRequest::where('status', 'new')->count(),
                'total_requests' => CarRequest::count(),
                'unread_messages' => ContactMessage::where('is_read', false)->count(),
                'total_makes' => Make::count(),
                'views_7d' => $views7d,
            ],
            'recentRequests' => CarRequest::with('car:id,title,slug')
                ->latest()
                ->take(6)
                ->get(),
            'recentCars' => Car::with(['make:id,name', 'carModel:id,name', 'images'])
                ->latest()
                ->take(5)
                ->get(),
        ]);
    }
}
