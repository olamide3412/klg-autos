<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\CarModel;
use App\Models\Make;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CarController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'make', 'condition', 'status']);

        $cars = Car::with(['make:id,name', 'carModel:id,name', 'images'])
            ->filter($filters)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Auth/Cars/Index', [
            'cars' => $cars,
            'makes' => Make::orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('Auth/Cars/Form', [
            'car' => null,
            'makes' => Make::orderBy('name')->get(['id', 'name']),
            'models' => CarModel::orderBy('name')->get(['id', 'make_id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateCar($request);

        DB::transaction(function () use ($validated) {
            $make = Make::find($validated['make_id']);
            $model = CarModel::find($validated['car_model_id']);
            $title = trim($validated['title'] ?? '') !== ''
                ? trim($validated['title'])
                : trim("{$validated['year']} {$make?->name} {$model?->name} " . ($validated['variant'] ?? ''));

            $car = Car::create([
                ...collect($validated)->except(['images'])->all(),
                'title' => $title,
                'slug' => Car::generateUniqueSlug($title),
                'features' => $this->normalizeFeatures($validated['features'] ?? []),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
            ]);

            $this->syncImages($car, $validated['images'] ?? []);
        });

        return redirect()->route('admin.cars.index')->with('success', 'Vehicle added successfully.');
    }

    public function edit(Car $car)
    {
        $car->load(['images', 'make', 'carModel']);

        return Inertia::render('Auth/Cars/Form', [
            'car' => $car,
            'makes' => Make::orderBy('name')->get(['id', 'name']),
            'models' => CarModel::orderBy('name')->get(['id', 'make_id', 'name']),
        ]);
    }

    public function update(Request $request, Car $car)
    {
        $validated = $this->validateCar($request);
        $oldPaths = $car->images()->pluck('path')->all();

        DB::transaction(function () use ($validated, $car) {
            $make = Make::find($validated['make_id']);
            $model = CarModel::find($validated['car_model_id']);
            $title = trim($validated['title'] ?? '') !== ''
                ? trim($validated['title'])
                : trim("{$validated['year']} {$make?->name} {$model?->name} " . ($validated['variant'] ?? ''));

            $car->update([
                ...collect($validated)->except(['images'])->all(),
                'title' => $title,
                'slug' => $car->title !== $title ? Car::generateUniqueSlug($title, $car->id) : $car->slug,
                'features' => $this->normalizeFeatures($validated['features'] ?? []),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
            ]);

            $this->syncImages($car, $validated['images'] ?? []);
        });

        $newPaths = collect($validated['images'] ?? [])->pluck('path')->filter()->values()->all();
        $removedPaths = array_values(array_diff($oldPaths, $newPaths));
        $this->deleteUnusedStoredCarImages($removedPaths);

        return redirect()->route('admin.cars.index')->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Car $car)
    {
        $oldPaths = $car->images()->pluck('path')->all();

        DB::transaction(function () use ($car) {
            $car->images()->delete();
            $car->delete();
        });

        $this->deleteUnusedStoredCarImages($oldPaths);

        return redirect()->route('admin.cars.index')->with('success', 'Vehicle deleted.');
    }

    private function validateCar(Request $request): array
    {
        return $request->validate([
            'make_id' => 'required|exists:makes,id',
            'car_model_id' => ['required', Rule::exists('car_models', 'id')->where('make_id', $request->input('make_id'))],
            'title' => 'nullable|string|max:200',
            'variant' => 'nullable|string|max:120',
            'year' => 'required|integer|min:1950|max:' . (date('Y') + 2),
            'price' => 'required|integer|min:0',
            'mileage' => 'nullable|integer|min:0',
            'condition' => 'required|in:' . implode(',', CarCondition::values()),
            'body_type' => 'nullable|string|max:60',
            'fuel_type' => 'nullable|string|max:40',
            'transmission' => 'nullable|string|max:40',
            'engine' => 'nullable|string|max:100',
            'drivetrain' => 'nullable|string|max:40',
            'exterior_color' => 'nullable|string|max:60',
            'interior_color' => 'nullable|string|max:60',
            'vin' => 'nullable|string|max:64',
            'description' => 'nullable|string|max:10000',
            'features' => 'nullable|array',
            'features.*' => 'nullable|string|max:120',
            'status' => 'required|in:' . implode(',', CarStatus::values()),
            'is_featured' => 'nullable|boolean',
            'model_3d_path' => 'nullable|string|max:500',
            'images' => 'nullable|array',
            'images.*.path' => 'required|string|max:500',
            'images.*.alt' => 'nullable|string|max:200',
            'images.*.is_primary' => 'nullable|boolean',
        ]);
    }

    private function normalizeFeatures(array $features): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($f) => trim((string) $f),
            $features
        ))));
    }

    private function syncImages(Car $car, array $images): void
    {
        $car->images()->delete();

        $hasPrimary = collect($images)->contains(fn ($img) => ! empty($img['is_primary']));

        foreach (array_values($images) as $index => $img) {
            if (empty($img['path'])) {
                continue;
            }
            CarImage::create([
                'car_id' => $car->id,
                'path' => $img['path'],
                'alt' => $img['alt'] ?? $car->title,
                'sort_order' => $index,
                'is_primary' => $hasPrimary ? ! empty($img['is_primary']) : $index === 0,
            ]);
        }
    }

    private function deleteUnusedStoredCarImages(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (! is_string($path) || ! str_starts_with($path, '/storage/cars/') || str_contains($path, '..')) {
                continue;
            }

            if (CarImage::where('path', $path)->exists()) {
                continue;
            }

            $relative = ltrim(substr($path, strlen('/storage/')), '/');
            if ($relative !== '' && Storage::disk('public')->exists($relative)) {
                Storage::disk('public')->delete($relative);
            }
        }
    }
}
