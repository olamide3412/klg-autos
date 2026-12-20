<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CarModel extends Model
{
    use HasFactory;

    protected $fillable = ['make_id', 'name', 'slug'];

    protected static function booted(): void
    {
        static::creating(function (CarModel $model) {
            if (! $model->slug) {
                $model->slug = Str::slug($model->name);
            }
        });
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(Make::class);
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }
}
