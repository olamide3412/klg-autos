<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class PageAnalyticsController extends Controller
{
    /**
     * Human-friendly titles and categories for KLG Autos routes.
     */
    private const ROUTE_META = [
        // ── Public Showroom ──────────────────────────────────────────────────
        'home'                     => ['Homepage (3D Showroom)', 'Showroom'],
        'cars.index'               => ['Car Inventory / Showroom', 'Inventory'],
        'cars.show'                => ['Car Detail Page', 'Inventory'],
        'car-requests.create'      => ['Request a Car Form', 'Leads'],
        'about'                    => ['About KLG Autos', 'Company'],
        'services.index'           => ['Our Services', 'Company'],
        'faq'                      => ['Frequently Asked Questions', 'Support'],
        'contact'                  => ['Contact Us', 'Leads'],
        'blog.index'               => ['Blog & Automotive News', 'Content'],
        'blog.show'                => ['Blog Article', 'Content'],
        'testimonials.index'       => ['Client Reviews / Testimonials', 'Social Proof'],
        'pages.privacy'            => ['Privacy Policy', 'Legal'],
        'pages.terms'              => ['Terms of Use', 'Legal'],
        'login'                    => ['Staff Sign In', 'Auth'],

        // ── Admin Portal ─────────────────────────────────────────────────────
        'dashboard'                => ['Admin Dashboard', 'Admin'],
        'admin.cars.index'         => ['Admin: Cars List', 'Admin'],
        'admin.cars.create'        => ['Admin: Add Car', 'Admin'],
        'admin.cars.edit'          => ['Admin: Edit Car', 'Admin'],
        'admin.cars.import'        => ['Admin: CSV Bulk Import', 'Admin'],
        'admin.makes.index'        => ['Admin: Makes & Models', 'Admin'],
        'admin.requests.index'     => ['Admin: Car Requests Inbox', 'Admin'],
        'admin.messages.index'     => ['Admin: Contact Messages', 'Admin'],
        'admin.faqs.index'         => ['Admin: FAQs Manager', 'Admin'],
        'admin.blog.index'         => ['Admin: Blog Manager', 'Admin'],
        'admin.blog.create'        => ['Admin: New Blog Post', 'Admin'],
        'admin.blog.edit'          => ['Admin: Edit Blog Post', 'Admin'],
        'admin.testimonials.index' => ['Admin: Testimonials Moderation', 'Admin'],
        'admin.settings.index'     => ['Admin: Site Settings', 'Admin'],
        'admin.profile.edit'       => ['Admin: Profile', 'Admin'],
    ];

    public function index(Request $request)
    {
        $preset    = $request->query('preset');
        $startDate = $request->query('start_date');
        $endDate   = $request->query('end_date');
        $portal    = $request->query('portal', 'public');
        $device    = $request->query('device_type', '');
        $search    = trim((string) $request->query('search', ''));

        // Default to Last 7 Days for meaningful page rankings
        if (! $preset && ! $startDate && ! $endDate) {
            $preset    = '7d';
            $startDate = now()->subDays(6)->toDateString();
            $endDate   = now()->toDateString();
        } elseif (! $preset && ($startDate || $endDate)) {
            $preset = 'custom';
        }

        if (! in_array($portal, ['public', 'admin', 'all'], true)) {
            $portal = 'public';
        }

        $baseQuery = DB::table('page_visit_stats')
            ->when($startDate, fn ($q) => $q->where('visit_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->where('visit_date', '<=', $endDate))
            ->when($portal !== 'all', fn ($q) => $q->where('portal', $portal))
            ->when($device !== '', fn ($q) => $q->where('device_type', $device));

        // Ranked pages with device breakdown
        $rows = (clone $baseQuery)
            ->select([
                'route_name',
                'portal',
                DB::raw('SUM(visits_count) as total_visits'),
                DB::raw("SUM(CASE WHEN device_type = 'desktop' THEN visits_count ELSE 0 END) as desktop_visits"),
                DB::raw("SUM(CASE WHEN device_type = 'mobile' THEN visits_count ELSE 0 END) as mobile_visits"),
                DB::raw("SUM(CASE WHEN device_type = 'tablet' THEN visits_count ELSE 0 END) as tablet_visits"),
                DB::raw('MAX(visit_date) as last_visited'),
            ])
            ->groupBy('route_name', 'portal')
            ->orderByDesc('total_visits')
            ->get();

        $routeCollection = Route::getRoutes();

        $enriched = $rows->map(function ($row) use ($routeCollection) {
            [$label, $category] = $this->resolveRouteMeta($row->route_name);
            $path = $this->resolveRoutePath($row->route_name, $routeCollection);

            return [
                'route_name'     => $row->route_name,
                'label'          => $label,
                'category'       => $category,
                'path'           => $path,
                'portal'         => $row->portal,
                'total_visits'   => (int) $row->total_visits,
                'desktop_visits' => (int) $row->desktop_visits,
                'mobile_visits'  => (int) $row->mobile_visits,
                'tablet_visits'  => (int) $row->tablet_visits,
                'last_visited'   => $row->last_visited,
            ];
        });

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $enriched = $enriched->filter(function (array $item) use ($needle) {
                return str_contains(mb_strtolower($item['label']), $needle)
                    || str_contains(mb_strtolower($item['category']), $needle)
                    || str_contains(mb_strtolower($item['path']), $needle)
                    || str_contains(mb_strtolower($item['route_name']), $needle);
            });
        }

        $totalVisits   = (int) $enriched->sum('total_visits');
        $mobileVisits  = (int) $enriched->sum('mobile_visits');
        $tabletVisits  = (int) $enriched->sum('tablet_visits');
        $desktopVisits = (int) $enriched->sum('desktop_visits');

        $pages = $enriched
            ->take(100)
            ->map(function (array $item) use ($totalVisits) {
                $item['share_percent'] = $totalVisits > 0
                    ? round(($item['total_visits'] / $totalVisits) * 100, 1)
                    : 0;

                return $item;
            })
            ->values();

        // Daily trend (most recent 30 active days in range, chronological order)
        $dailyTrend = (clone $baseQuery)
            ->select([
                'visit_date',
                DB::raw('SUM(visits_count) as visits'),
            ])
            ->groupBy('visit_date')
            ->orderByDesc('visit_date')
            ->limit(30)
            ->get()
            ->reverse()
            ->map(fn ($r) => [
                'date'   => $r->visit_date,
                'visits' => (int) $r->visits,
            ])
            ->values();

        // Top Viewed Cars (from car_id > 0)
        $topCarRows = (clone $baseQuery)
            ->where('car_id', '>', 0)
            ->select([
                'car_id',
                DB::raw('SUM(visits_count) as total_visits'),
                DB::raw("SUM(CASE WHEN device_type = 'mobile' THEN visits_count ELSE 0 END) as mobile_visits"),
                DB::raw("SUM(CASE WHEN device_type = 'desktop' THEN visits_count ELSE 0 END) as desktop_visits"),
                DB::raw('MAX(visit_date) as last_visited'),
            ])
            ->groupBy('car_id')
            ->orderByDesc('total_visits')
            ->limit(10)
            ->get();

        $carModels = Car::with(['make:id,name', 'images'])
            ->whereIn('id', $topCarRows->pluck('car_id'))
            ->get()
            ->keyBy('id');

        $topCars = $topCarRows->map(function ($row) use ($carModels) {
            $car = $carModels->get($row->car_id);
            if (! $car) {
                return null;
            }

            return [
                'id'             => $car->id,
                'title'          => $car->title,
                'slug'           => $car->slug,
                'price'          => $car->price,
                'status'         => $car->status,
                'image'          => $car->primary_image_url,
                'total_visits'   => (int) $row->total_visits,
                'mobile_visits'  => (int) $row->mobile_visits,
                'desktop_visits' => (int) $row->desktop_visits,
                'last_visited'   => $row->last_visited,
            ];
        })->filter()->values();

        return Inertia::render('Auth/Analytics/Index', [
            'pages'       => $pages,
            'daily_trend' => $dailyTrend,
            'top_cars'    => $topCars,
            'summary'     => [
                'total_visits'   => $totalVisits,
                'desktop_visits' => $desktopVisits,
                'mobile_visits'  => $mobileVisits,
                'tablet_visits'  => $tabletVisits,
                'mobile_share'   => $totalVisits > 0 ? round((($mobileVisits + $tabletVisits) / $totalVisits) * 100, 1) : 0,
                'unique_pages'   => $pages->count(),
                'top_page'       => $pages->first(),
            ],
            'filters' => [
                'preset'      => $preset ?? '7d',
                'start_date'  => $startDate ?? '',
                'end_date'    => $endDate ?? '',
                'portal'      => $portal,
                'device_type' => $device,
                'search'      => $search,
            ],
        ]);
    }

    /**
     * @return array{0: string, 1: string} [label, category]
     */
    private function resolveRouteMeta(string $routeName): array
    {
        if (isset(self::ROUTE_META[$routeName])) {
            return self::ROUTE_META[$routeName];
        }

        $clean = preg_replace('/^(admin|pages)\./', '', $routeName);
        $parts = array_values(array_filter(explode('.', $clean), fn ($p) => $p !== 'index'));
        $label = implode(' › ', array_map(fn ($p) => ucwords(str_replace(['-', '_'], ' ', $p)), $parts))
            ?: ucwords(str_replace(['.', '-', '_'], ' ', $routeName));

        $category = str_starts_with($routeName, 'admin.') ? 'Admin' : 'General';

        return [$label, $category];
    }

    private function resolveRoutePath(string $routeName, $routeCollection): string
    {
        $route = $routeCollection->getByName($routeName);
        if ($route) {
            $uri = ltrim($route->uri(), '/');

            return '/' . $uri;
        }

        return '/' . str_replace('.', '/', $routeName);
    }
}
