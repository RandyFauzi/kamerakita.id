<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingShowcaseSetting extends Model
{
    protected $fillable = [
        'is_enabled',
        'eyebrow',
        'title',
        'subtitle',
        'cta_label',
        'cta_url',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'is_enabled' => true,
            'eyebrow' => 'GALERI & VIDEO',
            'title' => 'Momen Kontributor & Video Highlight',
            'subtitle' => 'Cuplikan dokumentasi nyata aktivitas kontributor di lapangan serta video cerita dan panduan singkat dari tim KameraKita.',
            'cta_label' => 'Gabung Sekarang',
            'cta_url' => '/register',
        ]);
    }
}
