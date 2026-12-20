<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimony extends Model
{
    use HasFactory;

    protected $table = 'testimonials';

    protected $fillable = [
        'name',
        'occupation',
        'avatar',
        'rating',
        'message',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'rating' => 'integer',
        'sort_order' => 'integer',
    ];

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved')->orderBy('sort_order')->latest();
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending')->latest();
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected')->latest();
    }
}
