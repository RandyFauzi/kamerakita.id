<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Household extends Model
{
    use HasFactory;

    public const DEFAULT_QUOTA_HOURS = 50.0;
    public const CLUSTER_RADIUS_METERS = 15.0;

    protected $fillable = [
        'code',
        'name',
        'province',
        'city',
        'district',
        'address',
        'latitude',
        'longitude',
        'accuracy_meters',
        'quota_hours',
        'notes',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'accuracy_meters' => 'float',
        'quota_hours' => 'float',
    ];

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }

    public function distanceMetersTo(float $lat, float $lng): float
    {
        $earthRadius = 6371000.0; // meters
        $latFrom = deg2rad((float) $this->latitude);
        $lonFrom = deg2rad((float) $this->longitude);
        $latTo = deg2rad($lat);
        $lonTo = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2)
            + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return $angle * $earthRadius;
    }
}
