<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\Make;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CarController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only([
            'search', 'make', 'model', 'condition', 'body_type',
            'fuel_type', 'transmission', 'year_from', 'year_to',
            'price_min', 'price_max', 'featured', 'has_3d', 'sort',
        ]);

        $query = Car::with(['make:id,name,slug', 'carModel:id,name,slug', 'images'])
            ->where('status', '!=', 'sold')
            ->filter($filters);

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'year_desc' => $query->orderBy('year', 'desc')->latest(),
            'mileage_asc' => $query->orderByRaw('mileage IS NULL, mileage ASC'),
            default => $query->orderByDesc('is_featured')->latest(),
        };

        $cars = $query->paginate(12)->withQueryString();

        $makes = Make::orderBy('name')->get(['id', 'name', 'slug']);
        $models = CarModel::orderBy('name')->get(['id', 'make_id', 'name', 'slug']);

        $filterOptions = [
            'body_types' => Car::whereNotNull('body_type')->where('body_type', '!=', '')->distinct()->orderBy('body_type')->pluck('body_type'),
            'fuel_types' => Car::whereNotNull('fuel_type')->where('fuel_type', '!=', '')->distinct()->orderBy('fuel_type')->pluck('fuel_type'),
            'transmissions' => Car::whereNotNull('transmission')->where('transmission', '!=', '')->distinct()->orderBy('transmission')->pluck('transmission'),
        ];

        $seo = (new SeoData(
            title: 'Car Inventory & Showroom',
            description: 'Browse our complete selection of brand new, foreign used, and Nigerian used cars for sale at KLG Autos. Filter by make, model, year, price, and condition.',
            jsonLd: [
                JsonLdBuilder::webPage('CollectionPage', 'Car Inventory', 'Available new and used cars at KLG Autos.', JsonLdBuilder::getBaseUrl() . '/cars'),
                JsonLdBuilder::breadcrumbs([
                    'Home' => JsonLdBuilder::getBaseUrl() . '/',
                    'Inventory' => JsonLdBuilder::getBaseUrl() . '/cars',
                ]),
            ]
        ))->toArray();

        return Inertia::render('Cars/Index', [
            'cars' => $cars,
            'makes' => $makes,
            'models' => $models,
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    public function show(string $slug): Response
    {
        $car = Car::with(['make', 'carModel', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Car::with(['make:id,name,slug', 'carModel:id,name,slug', 'images'])
            ->available()
            ->where('id', '!=', $car->id)
            ->where(function ($q) use ($car) {
                $q->where('make_id', $car->make_id)
                    ->orWhere('body_type', $car->body_type);
            })
            ->latest()
            ->take(4)
            ->get();

        $baseUrl = JsonLdBuilder::getBaseUrl();
        $seo = (new SeoData(
            title: "{$car->title} — " . format_ngn($car->price),
            description: $car->description ?: "{$car->year} {$car->make?->name} {$car->carModel?->name} ({$car->condition}) available at KLG Autos for " . format_ngn($car->price) . '.',
            ogImage: $car->primary_image_url,
            ogType: 'product',
            jsonLd: [
                JsonLdBuilder::vehicle($car),
                JsonLdBuilder::breadcrumbs([
                    'Home' => $baseUrl . '/',
                    'Inventory' => $baseUrl . '/cars',
                    $car->title => $baseUrl . '/cars/' . $car->slug,
                ]),
            ]
        ))->toArray();

        return Inertia::render('Cars/Show', [
            'car' => $car,
            'relatedCars' => $related,
            'seo' => $seo,
        ])->withViewData(['meta' => $seo]);
    }
}
