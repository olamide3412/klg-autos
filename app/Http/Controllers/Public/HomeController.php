<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Faq;
use App\Models\HeroSlide;
use App\Models\Make;
use App\Models\Setting;
use App\Models\Testimony;
use App\Services\Seo\SeoData;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $heroSlides = HeroSlide::active()->get();

        $featuredCars = Car::with(['make:id,name,slug', 'carModel:id,name,slug', 'images'])
            ->available()
            ->featured()
            ->latest()
            ->take(6)
            ->get();

        $latestCars = Car::with(['make:id,name,slug', 'carModel:id,name,slug', 'images'])
            ->available()
            ->latest()
            ->take(8)
            ->get();

        $makes = Make::withCount(['cars' => fn ($q) => $q->where('status', 'available')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $testimonials = Testimony::approved()
            ->take(6)
            ->get(['id', 'name', 'occupation', 'avatar', 'rating', 'message']);

        $rawConditionCounts = Car::available()
            ->select('condition')
            ->selectRaw('count(*) as total')
            ->groupBy('condition')
            ->pluck('total', 'condition');

        $conditionCounts = [
            'new' => (int) ($rawConditionCounts['new'] ?? 0),
            'foreign_used' => (int) ($rawConditionCounts['foreign_used'] ?? 0),
            'nigerian_used' => (int) ($rawConditionCounts['nigerian_used'] ?? 0),
        ];

        $stats = [
            'available_cars' => array_sum($conditionCounts),
            'makes_count' => $makes->count(),
            'models_3d_count' => Car::available()
                ->whereNotNull('model_3d_path')
                ->where('model_3d_path', '!=', '')
                ->count(),
        ];

        $bodyTypes = Car::available()
            ->whereNotNull('body_type')
            ->where('body_type', '!=', '')
            ->distinct()
            ->orderBy('body_type')
            ->pluck('body_type')
            ->values()
            ->all();

        $faqs = Faq::published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take(4)
            ->get(['id', 'category', 'question', 'answer']);

        // 3D showcase config
        $show3d = Setting::getBool('homepage.show_3d_section', true);
        $featured3dCar = null;
        $featured3dCarId = (string) setting('homepage.featured_3d_car_id', '');
        if ($featured3dCarId !== '') {
            $featured3dCar = Car::with(['make:id,name', 'carModel:id,name', 'images'])
                ->where('id', (int) $featured3dCarId)
                ->whereNotNull('model_3d_path')
                ->first();
        }
        $featured3dModelUrl = $featured3dCar?->model_3d_path
            ?: (string) setting('homepage.featured_3d_model_url', '');
        $featured3dPoster = $featured3dCar?->primary_image_url
            ?: (file_exists(public_path('models/sample-car-poster.webp')) ? '/models/sample-car-poster.webp' : '');

        // Only consider model URL active if it exists (remote URL or local public file)
        $hasValid3dModel = $featured3dModelUrl !== '' && (
            str_starts_with($featured3dModelUrl, 'http') ||
            file_exists(public_path(ltrim($featured3dModelUrl, '/')))
        );

        // app.blade.php already emits global WebSite and AutoDealer JSON-LD
        $seo = (new SeoData())->toArray();

        return Inertia::render('Home', [
            'heroSlides' => $heroSlides,
            'featuredCars' => $featuredCars,
            'latestCars' => $latestCars,
            'makes' => $makes,
            'testimonials' => $testimonials,
            'conditionCounts' => $conditionCounts,
            'bodyTypes' => $bodyTypes,
            'faqs' => $faqs,
            'stats' => $stats,
            'showcase3d' => [
                'enabled' => $show3d && $hasValid3dModel,
                'title' => (string) setting('homepage.featured_3d_title', 'Explore Vehicles in Interactive 3D'),
                'subtitle' => (string) setting('homepage.featured_3d_subtitle', 'Rotate, zoom, and inspect every angle right from your phone or desktop before visiting our showroom.'),
                'model_url' => $hasValid3dModel ? $featured3dModelUrl : '',
                'poster_url' => $featured3dPoster,
                'car' => $featured3dCar,
            ],
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }
}
