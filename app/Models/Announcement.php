<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    use HasFactory;

    public const TYPES = [
        'info' => 'Informasi',
        'success' => 'Pembaruan / Sukses',
        'warning' => 'Peringatan',
        'urgent' => 'Penting / Mendesak',
    ];

    public const FREQUENCIES = [
        'once' => [
            'label' => 'Sekali Saja (Per Akun)',
            'description' => 'Muncul 1x saja; setelah ditutup tidak muncul lagi.',
        ],
        'per_login' => [
            'label' => 'Setiap Kali Login',
            'description' => 'Muncul 1x pada setiap sesi login baru.',
        ],
        'daily' => [
            'label' => 'Sekali Sehari',
            'description' => 'Muncul maksimal 1x per 24 jam selama aktif.',
        ],
        'always' => [
            'label' => 'Selalu Muncul',
            'description' => 'Muncul setiap membuka halaman hingga jadwal berakhir.',
        ],
    ];

    public const ROLE_OPTIONS = [
        'all' => 'Semua Akun',
        'worker' => 'Worker',
        'mitra' => 'Mitra',
        'rekruter' => 'Rekruter',
        'admin' => 'Admin & Superadmin',
        'finance' => 'Finance',
        'accountant_tax' => 'Accountant & Tax',
    ];

    public const CONDITIONS = [
        'none' => 'Tanpa Syarat Khusus (Semua Target)',
        'missing_nik_wni' => 'Hanya WNI yang Belum Mengisi NIK',
        'missing_address_gps' => 'Hanya Partner yang Belum Mengisi Alamat & GPS',
    ];

    protected $fillable = [
        'title',
        'badge_label',
        'type',
        'body',
        'image_path',
        'cta_label',
        'cta_url',
        'target_roles',
        'frequency',
        'condition_type',
        'priority',
        'is_active',
        'starts_at',
        'ends_at',
        'created_by',
    ];

    protected $casts = [
        'target_roles' => 'array',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'priority' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dismissals(): HasMany
    {
        return $this->hasMany(AnnouncementDismissal::class);
    }

    public function scopeCurrentlyActive(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $now ??= now();

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function matchesUser(User $user): bool
    {
        $targets = $this->target_roles ?? [];
        if (empty($targets) || in_array('all', $targets, true)) {
            return true;
        }

        if ($user->hasFullAdminAccess() && in_array('admin', $targets, true)) {
            return true;
        }

        if (in_array($user->role, [User::ROLE_SUPERADMIN, 'admin', User::ROLE_FINANCE, User::ROLE_ACCOUNTANT_TAX], true)) {
            return in_array($user->role, $targets, true);
        }

        $partnerRole = $user->partner?->partner_role;
        if ($partnerRole) {
            return in_array($partnerRole, $targets, true);
        }

        return $user->role ? in_array($user->role, $targets, true) : false;
    }

    public function matchesCondition(User $user): bool
    {
        $condition = $this->condition_type ?? 'none';

        if ($condition === 'missing_nik_wni') {
            return $user->partner !== null
                && ! $user->hasFullAdminAccess()
                && ! in_array($user->role, ['finance', 'hr', 'accountant', 'accountant_tax'], true)
                && $user->partner->needsNikReminder();
        }

        if ($condition === 'missing_address_gps') {
            return $user->partner !== null
                && ! $user->hasFullAdminAccess()
                && ! in_array($user->role, ['finance', 'hr', 'accountant', 'accountant_tax'], true)
                && $user->partner->needsAddressGpsReminder();
        }

        return true;
    }

    public function shouldDisplayForUser(User $user, ?string $sessionId = null, ?CarbonInterface $now = null): bool
    {
        $now ??= now();

        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->gt($now)) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->lt($now)) {
            return false;
        }

        if (! $this->matchesUser($user)) {
            return false;
        }

        if (! $this->matchesCondition($user)) {
            return false;
        }

        if ($this->frequency === 'always') {
            return true;
        }

        $dismissal = $this->relationLoaded('dismissals')
            ? $this->dismissals->firstWhere('user_id', $user->id)
            : $this->dismissals()->where('user_id', $user->id)->first();

        if (! $dismissal || ! $dismissal->dismissed_at) {
            return true;
        }

        return match ($this->frequency) {
            'once' => false,
            'per_login' => $sessionId !== null && $dismissal->last_session_id !== $sessionId,
            'daily' => $dismissal->dismissed_at->lte($now->copy()->subDay()),
            default => false,
        };
    }

    public function sanitizedBody(): string
    {
        $raw = (string) $this->body;

        if (function_exists('clean')) {
            return clean($raw, 'default');
        }

        return nl2br(e($raw));
    }

    public function statusMeta(?CarbonInterface $now = null): array
    {
        $now ??= now();

        if (! $this->is_active) {
            return ['label' => 'Nonaktif', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'];
        }

        if ($this->starts_at && $this->starts_at->gt($now)) {
            return ['label' => 'Terjadwal', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'];
        }

        if ($this->ends_at && $this->ends_at->lt($now)) {
            return ['label' => 'Berakhir', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'];
        }

        return ['label' => 'Aktif', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'];
    }
}
