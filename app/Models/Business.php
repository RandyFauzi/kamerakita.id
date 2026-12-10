<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    use HasFactory;

    public const MAX_VIDEOS_PER_ACTIVITY = 10;
    public const MAX_VIDEO_MINUTES = 20;

    public const ACTIVITY_GROUPS = [
        'repairs_diy' => 'Repairs & DIY',
        'textile_craft' => 'Textile & Craft',
        'professional_trades' => 'Professional Trades',
        'hobbies_arts' => 'Hobbies & Arts',
        'technology_devices' => 'Technology & Devices',
        'specialized_skills' => 'Specialized Skills (Barista, Chef Knife Work, dll)',
    ];

    public const CATEGORIES = [
        'cafe_restaurant' => 'Cafe / Coffee Shop / Restoran',
        'workshop_repair' => 'Bengkel / Workshop / Servis',
        'tailor_craft' => 'Konveksi / Jahit / Kerajinan',
        'tech_service' => 'Servis Elektronik / Komputer / HP',
        'bakery_culinary' => 'Dapur Produksi / Culinary / Chef',
        'retail_store' => 'Toko / Retail / Gudang',
        'studio_creative' => 'Studio Seni / Hobi / Kreatif',
        'other' => 'Lainnya',
    ];

    public const LEGAL_ENTITIES = [
        'perorangan' => 'Usaha Perorangan / UMKM',
        'ud' => 'UD (Usaha Dagang)',
        'cv' => 'CV',
        'pt' => 'PT',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'code',
        'owner_partner_id',
        'mitra_partner_id',
        'business_name',
        'business_category',
        'legal_entity_type',
        'nib_number',
        'pic_name',
        'pic_phone',
        'province',
        'city',
        'district',
        'full_address',
        'latitude',
        'longitude',
        'gps_accuracy_meters',
        'operating_hours',
        'allowed_activity_groups',
        'site_permission_signed_at',
        'site_permission_signer_name',
        'site_permission_ip',
        'verification_status',
        'verified_at',
        'notes',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'gps_accuracy_meters' => 'float',
        'allowed_activity_groups' => 'array',
        'site_permission_signed_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'owner_partner_id');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'mitra_partner_id');
    }

    public function workers(): HasMany
    {
        return $this->hasMany(Partner::class, 'business_id')
            ->where('partner_role', Partner::ROLE_WORKER);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->business_category] ?? ucfirst((string) $this->business_category);
    }

    public static function nextCode(): string
    {
        $max = 0;
        foreach (self::query()->pluck('code') as $code) {
            if (preg_match('/^BIZ-(\d+)$/', (string) $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('BIZ-%04d', $max + 1);
    }
}
