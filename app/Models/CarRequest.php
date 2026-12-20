<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CarRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'car_id',
        'name',
        'email',
        'phone',
        'make',
        'model',
        'year_from',
        'year_to',
        'color',
        'condition',
        'budget_min',
        'budget_max',
        'transmission',
        'fuel_type',
        'timeline',
        'notes',
        'status',
        'internal_notes',
    ];

    protected $casts = [
        'year_from' => 'integer',
        'year_to' => 'integer',
        'budget_min' => 'integer',
        'budget_max' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (CarRequest $req) {
            if (! $req->reference) {
                $req->reference = 'KLG-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
            }
        });
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }
}
