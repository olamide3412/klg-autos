<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CarModel;
use App\Models\Make;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class MakeController extends Controller
{
    public function index()
    {
        return Inertia::render('Auth/Makes/Index', [
            'makes' => Make::with(['carModels' => fn ($q) => $q->withCount('cars')])
                ->withCount('cars')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:makes,name',
            'logo' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        Make::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'logo' => $validated['logo'] ?? null,
            'sort_order' => $validated['sort_order'] ?? (Make::max('sort_order') + 1),
        ]);

        return redirect()->back()->with('success', 'Make created.');
    }

    public function update(Request $request, Make $make)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:makes,name,' . $make->id,
            'logo' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $make->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'logo' => $validated['logo'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $make->sort_order,
        ]);

        return redirect()->back()->with('success', 'Make updated.');
    }

    public function destroy(Make $make)
    {
        if ($make->cars()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete a make that still has cars assigned to it.');
        }

        $make->delete();

        return redirect()->back()->with('success', 'Make deleted.');
    }

    public function storeModel(Request $request, Make $make)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $slug = Str::slug($validated['name']);
        if ($make->carModels()->where('slug', $slug)->exists()) {
            return redirect()->back()->with('error', 'That model already exists for this make.');
        }

        $make->carModels()->create([
            'name' => trim($validated['name']),
            'slug' => $slug,
        ]);

        return redirect()->back()->with('success', 'Model added.');
    }

    public function destroyModel(CarModel $carModel)
    {
        if ($carModel->cars()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete a model that still has cars assigned to it.');
        }

        $carModel->delete();

        return redirect()->back()->with('success', 'Model deleted.');
    }
}
