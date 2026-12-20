<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Make extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'logo', 'sort_order'];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Make $make) {
            if (! $make->slug) {
                $make->slug = Str::slug($make->name);
            }
        });
    }

    public function carModels(): HasMany
    {
        return $this->hasMany(CarModel::class)->orderBy('name');
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }
}
