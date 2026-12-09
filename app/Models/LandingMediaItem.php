<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingMediaItem extends Model
{
    public const TYPE_PHOTO = 'photo';
    public const TYPE_VIDEO = 'video';

    protected $fillable = [
        'media_type',
        'title',
        'caption',
        'author_name',
        'file_path',
        'thumbnail_path',
        'external_url',
        'is_featured',
        'sort_order',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePhotos(Builder $query): Builder
    {
        return $query->where('media_type', self::TYPE_PHOTO);
    }

    public function scopeVideos(Builder $query): Builder
    {
        return $query->where('media_type', self::TYPE_VIDEO);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }

    public function youtubeEmbedUrl(): ?string
    {
        $url = trim((string) $this->external_url);
        if ($url === '') {
            return null;
        }

        $patterns = [
            '~youtube\.com/watch\?v=([A-Za-z0-9_-]{6,})~i',
            '~youtu\.be/([A-Za-z0-9_-]{6,})~i',
            '~youtube\.com/shorts/([A-Za-z0-9_-]{6,})~i',
            '~youtube\.com/embed/([A-Za-z0-9_-]{6,})~i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return 'https://www.youtube-nocookie.com/embed/'.$matches[1].'?autoplay=1&rel=0';
            }
        }

        return null;
    }

    public function youtubeThumbnailUrl(): ?string
    {
        $url = trim((string) $this->external_url);
        if ($url === '') {
            return null;
        }

        $patterns = [
            '~youtube\.com/watch\?v=([A-Za-z0-9_-]{6,})~i',
            '~youtu\.be/([A-Za-z0-9_-]{6,})~i',
            '~youtube\.com/shorts/([A-Za-z0-9_-]{6,})~i',
            '~youtube\.com/embed/([A-Za-z0-9_-]{6,})~i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return 'https://i.ytimg.com/vi/'.$matches[1].'/hqdefault.jpg';
            }
        }

        return null;
    }
}
