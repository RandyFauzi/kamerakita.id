<?php

namespace App\Services;

use App\Models\Household;
use App\Models\Partner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HouseholdService
{
    public function assignPartnerToHousehold(Partner $partner, array $location): Household
    {
        $lat = round((float) $location['latitude'], 7);
        $lng = round((float) $location['longitude'], 7);
        $province = trim((string) $location['province']);
        $city = trim((string) $location['city']);
        $district = isset($location['district']) && trim((string) $location['district']) !== ''
            ? trim((string) $location['district'])
            : null;
        $address = trim((string) $location['full_address']);
        $accuracy = isset($location['accuracy_meters']) ? (float) $location['accuracy_meters'] : null;

        $nearest = $this->findNearestWithinRadius($lat, $lng, Household::CLUSTER_RADIUS_METERS);

        if (! $nearest) {
            $nearest = Household::create([
                'code' => $this->nextHouseholdCode(),
                'name' => $this->buildHouseholdName($city, $district),
                'province' => $province,
                'city' => $city,
                'district' => $district,
                'address' => $address,
                'latitude' => $lat,
                'longitude' => $lng,
                'accuracy_meters' => $accuracy,
                'quota_hours' => Household::DEFAULT_QUOTA_HOURS,
            ]);
        }

        $partner->update([
            'household_id' => $nearest->id,
            'full_address' => $address,
            'province' => $province,
            'city' => $city,
            'district' => $district,
            'latitude' => $lat,
            'longitude' => $lng,
            'gps_accuracy_meters' => $accuracy,
            'gps_captured_at' => now(),
        ]);

        return $nearest;
    }

    public function findNearestWithinRadius(float $lat, float $lng, float $radiusMeters = Household::CLUSTER_RADIUS_METERS): ?Household
    {
        // Fast bounding-box pre-filter (~0.001 deg ~ 111m) before exact Haversine
        $candidates = Household::query()
            ->whereBetween('latitude', [$lat - 0.001, $lat + 0.001])
            ->whereBetween('longitude', [$lng - 0.001, $lng + 0.001])
            ->get();

        $best = null;
        $bestDistance = $radiusMeters;

        foreach ($candidates as $candidate) {
            $distance = $candidate->distanceMetersTo($lat, $lng);
            if ($distance <= $bestDistance) {
                $bestDistance = $distance;
                $best = $candidate;
            }
        }

        return $best;
    }

    public function getDashboardData(array $filters = []): array
    {
        $households = Household::query()
            ->with(['partners:id,household_id,user_id,full_name,email,mitra_id,partner_role,status,province,city,district'])
            ->orderByDesc('id')
            ->get();

        $stats = $this->aggregateAtlasStats();
        $statsByUser = $stats['byUser'];
        $statsByEmail = $stats['byEmail'];

        $rows = $households->map(function (Household $hh) use ($statsByUser, $statsByEmail) {
            $approvedMinutes = 0;
            $pendingMinutes = 0;
            $rejectedMinutes = 0;
            $totalMinutes = 0;
            $taskCount = 0;

            $workers = $hh->partners->map(function (Partner $p) use ($statsByUser, $statsByEmail, &$approvedMinutes, &$pendingMinutes, &$rejectedMinutes, &$totalMinutes, &$taskCount) {
                $emailKey = strtolower(trim((string) $p->email));
                $stat = ($p->user_id ? $statsByUser->get($p->user_id) : null)
                    ?? ($emailKey !== '' ? $statsByEmail->get($emailKey) : null);

                $appMin = (float) ($stat->approved_minutes ?? 0);
                $penMin = (float) ($stat->pending_minutes ?? 0);
                $rejMin = (float) ($stat->rejected_minutes ?? 0);
                $totMin = (float) ($stat->total_minutes ?? 0);
                $cnt = (int) ($stat->task_count ?? 0);

                $approvedMinutes += $appMin;
                $pendingMinutes += $penMin;
                $rejectedMinutes += $rejMin;
                $totalMinutes += $totMin;
                $taskCount += $cnt;

                return [
                    'id' => $p->id,
                    'mitra_id' => $p->mitra_id,
                    'name' => $p->full_name,
                    'email' => $p->email,
                    'approved_hours' => round($appMin / 60, 2),
                    'total_hours' => round($totMin / 60, 2),
                    'has_atlas' => $cnt > 0 || $totMin > 0,
                ];
            })->values();

            $quotaHours = (float) ($hh->quota_hours ?: Household::DEFAULT_QUOTA_HOURS);
            $approvedHours = round($approvedMinutes / 60, 2);
            $pendingHours = round($pendingMinutes / 60, 2);
            $remainingHours = round(max(0, $quotaHours - $approvedHours), 2);
            $progressPercent = $quotaHours > 0 ? min(100, round(($approvedHours / $quotaHours) * 100, 1)) : 0;

            if ($taskCount === 0 && $totalMinutes <= 0) {
                $status = 'never_recorded';
                $statusLabel = __('households.status.never_recorded');
            } elseif ($approvedHours >= $quotaHours) {
                $status = 'quota_full';
                $statusLabel = __('households.status.quota_full');
            } elseif ($remainingHours <= 10) {
                $status = 'near_limit';
                $statusLabel = __('households.status.near_limit');
            } else {
                $status = 'active';
                $statusLabel = __('households.status.active');
            }

            return [
                'id' => $hh->id,
                'code' => $hh->code,
                'name' => $hh->name,
                'province' => $hh->province,
                'city' => $hh->city,
                'district' => $hh->district,
                'address' => $hh->address,
                'latitude' => (float) $hh->latitude,
                'longitude' => (float) $hh->longitude,
                'accuracy_meters' => $hh->accuracy_meters,
                'quota_hours' => $quotaHours,
                'approved_hours' => $approvedHours,
                'pending_hours' => $pendingHours,
                'remaining_hours' => $remainingHours,
                'progress_percent' => $progressPercent,
                'status' => $status,
                'status_label' => $statusLabel,
                'workers_count' => $workers->count(),
                'workers' => $workers->all(),
                'notes' => $hh->notes,
            ];
        });

        $provinces = $rows->pluck('province')->filter()->unique()->sort()->values();
        $cities = $rows->pluck('city')->filter()->unique()->sort()->values();

        $summary = [
            'total_households' => $rows->count(),
            'total_regions' => $cities->count(),
            'never_recorded_count' => $rows->where('status', 'never_recorded')->count(),
            'quota_full_count' => $rows->where('status', 'quota_full')->count(),
            'near_limit_count' => $rows->where('status', 'near_limit')->count(),
            'total_approved_hours' => round($rows->sum('approved_hours'), 2),
            'total_remaining_hours' => round($rows->sum('remaining_hours'), 2),
        ];

        $filtered = $rows->filter(function (array $row) use ($filters) {
            if (! empty($filters['status']) && $row['status'] !== $filters['status']) {
                return false;
            }
            if (! empty($filters['province']) && $row['province'] !== $filters['province']) {
                return false;
            }
            if (! empty($filters['city']) && $row['city'] !== $filters['city']) {
                return false;
            }
            if (! empty($filters['search'])) {
                $needle = mb_strtolower(trim((string) $filters['search']));
                $haystack = mb_strtolower(
                    $row['code'].' '.$row['name'].' '.$row['province'].' '.$row['city'].' '.($row['district'] ?? '').' '.$row['address'].' '.
                    collect($row['workers'])->pluck('name')->implode(' ').' '.
                    collect($row['workers'])->pluck('email')->implode(' ')
                );
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        return [
            'households' => $filtered,
            'summary' => $summary,
            'provinces' => $provinces,
            'cities' => $cities,
        ];
    }

    /**
     * @return array{byUser: Collection, byEmail: Collection}
     */
    private function aggregateAtlasStats(): array
    {
        $rows = DB::table('atlas_tasks')
            ->join('atlas_workers', 'atlas_tasks.atlas_worker_id', '=', 'atlas_workers.id')
            ->selectRaw('
                atlas_workers.user_id,
                LOWER(atlas_workers.atlas_email) as atlas_email,
                SUM(atlas_tasks.approved_minutes) as approved_minutes,
                SUM(atlas_tasks.review_minutes) as pending_minutes,
                SUM(atlas_tasks.rejected_minutes) as rejected_minutes,
                SUM(atlas_tasks.worked_minutes) as total_minutes,
                COUNT(atlas_tasks.id) as task_count
            ')
            ->groupBy('atlas_workers.user_id', 'atlas_workers.atlas_email')
            ->get();

        return [
            'byUser' => $rows->whereNotNull('user_id')->keyBy('user_id'),
            'byEmail' => $rows->keyBy('atlas_email'),
        ];
    }

    private function nextHouseholdCode(): string
    {
        $max = 0;
        foreach (Household::query()->pluck('code') as $code) {
            if (preg_match('/^HH-(\d+)$/', (string) $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('HH-%04d', $max + 1);
    }

    private function buildHouseholdName(string $city, ?string $district): string
    {
        return $district ? "Rumah {$district}, {$city}" : "Rumah {$city}";
    }
}
