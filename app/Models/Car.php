<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Car extends Model
{
    use HasFactory;

    protected $fillable = [
        'make_id',
        'car_model_id',
        'title',
        'slug',
        'variant',
        'year',
        'price',
        'mileage',
        'condition',
        'body_type',
        'fuel_type',
        'transmission',
        'engine',
        'drivetrain',
        'exterior_color',
        'interior_color',
        'vin',
        'description',
        'features',
        'status',
        'is_featured',
        'is_sample',
        'model_3d_path',
    ];

    protected $casts = [
        'year' => 'integer',
        'price' => 'integer',
        'mileage' => 'integer',
        'features' => 'array',
        'is_featured' => 'boolean',
        'is_sample' => 'boolean',
    ];

    protected $appends = ['primary_image_url'];

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'car';
        $slug = $base;
        $counter = 2;

        while (
            self::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(Make::class);
    }

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'car_model_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(CarRequest::class);
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        if ($this->relationLoaded('images')) {
            $primary = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

            return $primary?->path;
        }

        $primary = $this->images()->first();

        return $primary?->path;
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $term = '%' . trim($search) . '%';
                $q->where(function (Builder $inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhere('variant', 'like', $term)
                        ->orWhere('body_type', 'like', $term)
                        ->orWhere('exterior_color', 'like', $term)
                        ->orWhere('vin', 'like', $term)
                        ->orWhereHas('make', fn ($m) => $m->where('name', 'like', $term))
                        ->orWhereHas('carModel', fn ($m) => $m->where('name', 'like', $term));
                });
            })
            ->when($filters['make'] ?? null, fn (Builder $q, $make) => is_numeric($make)
                ? $q->where('make_id', (int) $make)
                : $q->whereHas('make', fn ($m) => $m->where('slug', $make)))
            ->when($filters['model'] ?? null, fn (Builder $q, $model) => is_numeric($model)
                ? $q->where('car_model_id', (int) $model)
                : $q->whereHas('carModel', fn ($m) => $m->where('slug', $model)))
            ->when($filters['condition'] ?? null, fn (Builder $q, string $cond) => $q->where('condition', $cond))
            ->when($filters['body_type'] ?? null, fn (Builder $q, string $body) => $q->where('body_type', $body))
            ->when($filters['fuel_type'] ?? null, fn (Builder $q, string $fuel) => $q->where('fuel_type', $fuel))
            ->when($filters['transmission'] ?? null, fn (Builder $q, string $trans) => $q->where('transmission', $trans))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['year_from'] ?? null, fn (Builder $q, $y) => $q->where('year', '>=', (int) $y))
            ->when($filters['year_to'] ?? null, fn (Builder $q, $y) => $q->where('year', '<=', (int) $y))
            ->when($filters['price_min'] ?? null, fn (Builder $q, $p) => $q->where('price', '>=', (int) $p))
            ->when($filters['price_max'] ?? null, fn (Builder $q, $p) => $q->where('price', '<=', (int) $p))
            ->when(! empty($filters['featured']), fn (Builder $q) => $q->where('is_featured', true))
            ->when(! empty($filters['has_3d']), fn (Builder $q) => $q->whereNotNull('model_3d_path')->where('model_3d_path', '!=', ''));
    }
}
