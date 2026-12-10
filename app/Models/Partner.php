<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Partner extends Model
{
    use HasUuids, HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_SUSPENDED = 'suspended';

    public const ROLE_WORKER = 'worker';
    public const ROLE_MITRA = 'mitra';
    public const ROLE_REKRUTER = 'rekruter';
    public const ROLE_MAIN_ACCOUNT = 'main_account';
    public const ROLE_BUSINESS_OWNER = 'business_owner';

    public const TRACK_HOUSEHOLD = 'household';
    public const TRACK_COMMERCIAL = 'commercial';

    public const DEFAULT_WORKER_HOURLY_RATE_IDR = 60000;
    public const MITRA_WORKER_HOURLY_RATE_IDR = 50000;
    public const MITRA_COMMISSION_HOURLY_RATE_IDR = 10000;
    public const TEAM_PACKAGE_HOURLY_RATE_IDR = 60000;

    public const COMMERCIAL_WORKER_HOURLY_RATE_IDR = 70000;
    public const BUSINESS_OWNER_COMMISSION_HOURLY_RATE_IDR = 10000;
    public const MITRA_COMMERCIAL_COMMISSION_HOURLY_RATE_IDR = 10000;

    /** All valid partner roles */
    public const ALL_ROLES = [self::ROLE_WORKER, self::ROLE_MITRA, self::ROLE_REKRUTER, self::ROLE_MAIN_ACCOUNT, self::ROLE_BUSINESS_OWNER];

    /** Roles that own a referral code and can recruit workers */
    public const RECRUITER_ROLES = [self::ROLE_MITRA, self::ROLE_REKRUTER, self::ROLE_MAIN_ACCOUNT, self::ROLE_BUSINESS_OWNER];

    /** Roles that manage sub-workers under mitra_parent_id */
    public const TEAM_PARENT_ROLES = [self::ROLE_MITRA, self::ROLE_MAIN_ACCOUNT, self::ROLE_BUSINESS_OWNER];

    protected $fillable = [
        'partner_role',           // worker, mitra, rekruter, main_account, business_owner
        'project_track',          // household, commercial
        'narration_language',     // id, en
        'mitra_parent_id',        // referencing the parent Mitra or Business Owner
        'household_id',
        'business_id',
        'mitra_id',               // e.g., KMK-001
        'nik',
        'npwp',
        'tax_entity_type',
        'ptkp_status',
        'is_tax_exempt',
        'full_name',
        'registration_date',
        'whatsapp_number',
        'email',
        'full_address',
        'province',
        'city',
        'district',
        'latitude',
        'longitude',
        'gps_accuracy_meters',
        'gps_captured_at',
        'commercial_consent_signed_at',
        'country_code',
        'bank_name',
        'bank_account_number',
        'bank_account_owner',
        'payment_method',
        'airtm_username',
        'smartphone_type',
        'has_headstrap',
        'status',
        'group_name',
        'referral_code',          // personal code for Mitra/Rekruter to share with workers
        'recruiter_partner_id',   // FK to Mitra/Rekruter who recruited this worker
        'is_client_registered',
        'base_hourly_rate',
        'user_id',
        'is_vip',
        'bypass_worker_bank_onboarding',
    ];

    /**
     * Auto-generate a unique referral code when a Mitra or Rekruter partner is created.
     */
    protected static function booted(): void
    {
        static::creating(function (Partner $partner) {
            if (empty($partner->registration_date)) {
                $partner->registration_date = now('Asia/Makassar')->toDateString();
            }

            if (in_array($partner->partner_role, self::RECRUITER_ROLES) && empty($partner->referral_code)) {
                do {
                    $code = 'REF-' . strtoupper(Str::random(6));
                } while (self::where('referral_code', $code)->exists());

                $partner->referral_code = $code;
            }
        });

        static::saving(function (Partner $partner) {
            if (in_array($partner->partner_role, self::RECRUITER_ROLES) && empty($partner->referral_code)) {
                do {
                    $code = 'REF-' . strtoupper(Str::random(6));
                } while (self::where('referral_code', $code)->exists());

                $partner->referral_code = $code;
            }
        });

        $clearCache = function (Partner $partner) {
            app(\App\Services\DashboardCacheService::class)->invalidateForPartner($partner);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    protected $casts = [
        'registration_date' => 'date',
        'has_headstrap' => 'boolean',
        'is_client_registered' => 'boolean',
        'is_vip' => 'boolean',
        'bypass_worker_bank_onboarding' => 'boolean',
        'is_tax_exempt' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'gps_accuracy_meters' => 'float',
        'gps_captured_at' => 'datetime',
        'commercial_consent_signed_at' => 'datetime',
    ];

    public static function nextMitraId(): string
    {
        $highest = 0;

        foreach (static::query()->where('mitra_id', 'like', 'KMK-%')->pluck('mitra_id') as $mitraId) {
            if (preg_match('/^KMK-(\d+)$/D', $mitraId, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return 'KMK-'.str_pad($highest + 1, 3, '0', STR_PAD_LEFT);
    }

    public function bypassesWorkerBankOnboarding(): bool
    {
        return (bool) ($this->bypass_worker_bank_onboarding ?? true);
    }

    public function effectiveRole(): string
    {
        $role = strtolower(trim((string) $this->partner_role));

        return $role === self::ROLE_MAIN_ACCOUNT && ! app(\App\Services\MainAccountMode::class)->enabled()
            ? self::ROLE_WORKER
            : $role;
    }

    public function isWorker(): bool
    {
        return $this->effectiveRole() === self::ROLE_WORKER;
    }

    public function isMitra(): bool
    {
        return strtolower(trim((string) $this->partner_role)) === self::ROLE_MITRA;
    }

    public function isBusinessOwner(): bool
    {
        return strtolower(trim((string) $this->partner_role)) === self::ROLE_BUSINESS_OWNER;
    }

    public function isCommercial(): bool
    {
        return strtolower(trim((string) ($this->project_track ?? self::TRACK_HOUSEHOLD))) === self::TRACK_COMMERCIAL
            || $this->isBusinessOwner()
            || $this->business_id !== null;
    }

    public function isHousehold(): bool
    {
        return ! $this->isCommercial();
    }

    public function isMainAccount(): bool
    {
        return $this->effectiveRole() === self::ROLE_MAIN_ACCOUNT;
    }

    public function makeMainAccount(): bool
    {
        $this->partner_role = self::ROLE_MAIN_ACCOUNT;
        if (empty($this->referral_code)) {
            do {
                $code = 'REF-' . strtoupper(Str::random(6));
            } while (self::where('referral_code', $code)->exists());
            $this->referral_code = $code;
        }

        return $this->save();
    }

    public function isTeamParent(): bool
    {
        return in_array($this->effectiveRole(), self::TEAM_PARENT_ROLES, true);
    }

    public function hasStandardPortalAccess(): bool
    {
        return in_array(strtolower(trim((string) $this->partner_role)), self::ALL_ROLES, true);
    }

    public function subWorkerHourlyRate(): int
    {
        if ($this->isBusinessOwner()) {
            return self::COMMERCIAL_WORKER_HOURLY_RATE_IDR;
        }

        return $this->isMainAccount()
            ? self::DEFAULT_WORKER_HOURLY_RATE_IDR
            : self::MITRA_WORKER_HOURLY_RATE_IDR;
    }

    public function teamCommissionHourlyRate(): int
    {
        if ($this->isBusinessOwner()) {
            return self::BUSINESS_OWNER_COMMISSION_HOURLY_RATE_IDR;
        }

        return $this->isMitra() ? self::MITRA_COMMISSION_HOURLY_RATE_IDR : 0;
    }

    public function effectiveHourlyRate(): float
    {
        if ($this->base_hourly_rate > 0) {
            return (float) $this->base_hourly_rate;
        }

        if ($this->isWorker() && $this->isCommercial()) {
            return (float) self::COMMERCIAL_WORKER_HOURLY_RATE_IDR;
        }

        if ($this->mitraParent) {
            return (float) $this->mitraParent->subWorkerHourlyRate();
        }

        return (float) self::DEFAULT_WORKER_HOURLY_RATE_IDR;
    }

    public function roleLabel(): string
    {
        return match ($this->effectiveRole()) {
            self::ROLE_MAIN_ACCOUNT => 'Main Account',
            self::ROLE_MITRA => 'Mitra',
            self::ROLE_BUSINESS_OWNER => 'Business Owner',
            self::ROLE_REKRUTER => 'Rekruter',
            default => $this->isCommercial() ? 'Kontributor Komersil' : 'Kontributor',
        };
    }

    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_SUSPENDED) {
            return 'Suspended';
        }

        $latestDate = $this->video_work_reports_max_submission_date;
        if ($latestDate === null && $this->relationLoaded('videoWorkReports')) {
            $latestDate = $this->videoWorkReports->max('submission_date');
        }
        if ($latestDate === null) {
            $latestDate = $this->videoWorkReports()->max('submission_date');
        }

        if (!$latestDate) {
            return 'Inactive';
        }

        $days = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($latestDate)->startOfDay());
        if ($days === 0) {
            return 'Aktif Hari Ini';
        }

        return "Aktif {$days} hari yang lalu";
    }

    public function statusBadgeClasses(): string
    {
        if ($this->status === self::STATUS_SUSPENDED) {
            return 'bg-red-50 text-red-700 border-red-200';
        }

        $latestDate = $this->video_work_reports_max_submission_date;
        if ($latestDate === null && $this->relationLoaded('videoWorkReports')) {
            $latestDate = $this->videoWorkReports->max('submission_date');
        }
        if ($latestDate === null) {
            $latestDate = $this->videoWorkReports()->max('submission_date');
        }

        if (!$latestDate) {
            return 'bg-gray-50 text-gray-600 border-gray-200';
        }

        $days = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($latestDate)->startOfDay());
        if ($days === 0) {
            return 'bg-green-50 text-green-700 border-green-200';
        }

        return 'bg-amber-50 text-amber-700 border-amber-200';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relationship: A Worker belongs to a Mitra (Coordinator/Manager)
     */
    public function mitraParent(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'mitra_parent_id');
    }

    public function activeTeamParent(): BelongsTo
    {
        return $this->mitraParent()->whereIn('partner_role', app(\App\Services\MainAccountMode::class)->teamParentRoles());
    }

    public function effectiveTeamParent(): ?self
    {
        if ($this->partner_role === self::ROLE_MAIN_ACCOUNT && $this->isWorker()) {
            return null;
        }

        return $this->activeTeamParent;
    }

    /**
     * Relationship: A Mitra manages many Workers
     */
    public function workers(): HasMany
    {
        return $this->hasMany(Partner::class, 'mitra_parent_id');
    }

    /**
     * Relationship: Partner has many video submissions
     */
    public function videoWorkReports(): HasMany
    {
        return $this->hasMany(VideoWorkReport::class, 'partner_id');
    }

    /**
     * Relationship: The Mitra/Rekruter who recruited this Worker
     */
    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'recruiter_partner_id');
    }

    /**
     * Relationship: Workers recruited by this Mitra/Rekruter
     */
    public function recruitedWorkers(): HasMany
    {
        return $this->hasMany(Partner::class, 'recruiter_partner_id');
    }

    /**
     * Relationship: Commissions earned by this Rekruter
     */
    public function recruiterCommissions(): HasMany
    {
        return $this->hasMany(RecruiterCommission::class, 'recruiter_partner_id');
    }

    /**
     * Relationship: Partner has many recordings (Mobile App)
     */
    public function recordings(): HasMany
    {
        return $this->hasMany(Recording::class, 'partner_id');
    }

    /**
     * Relationship: Requests to become a Main Account
     */
    public function mainAccountRequests(): HasMany
    {
        return $this->hasMany(MainAccountRequest::class);
    }

    /**
     * WNI partners (country_code null or ID) must be reminded on dashboard while NIK is empty.
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function ownedBusinesses(): HasMany
    {
        return $this->hasMany(Business::class, 'owner_partner_id');
    }

    public function managedBusinesses(): HasMany
    {
        return $this->hasMany(Business::class, 'mitra_partner_id');
    }

    public function needsNikReminder(): bool
    {
        $country = strtoupper(trim((string) ($this->country_code ?? '')));
        $isWni = $country === '' || $country === 'ID';

        return $isWni && trim((string) ($this->nik ?? '')) === '';
    }

    public function needsAddressGpsReminder(): bool
    {
        return trim((string) ($this->full_address ?? '')) === ''
            || trim((string) ($this->city ?? '')) === ''
            || $this->latitude === null
            || $this->longitude === null;
    }
}
