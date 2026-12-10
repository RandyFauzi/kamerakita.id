<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Partner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BusinessService
{
    public function getBusinessDashboardData(Business $business): array
    {
        $workers = $business->workers()
            ->with('user:id,name,email,has_completed_onboarding')
            ->orderByDesc('created_at')
            ->get();

        $stats = $this->aggregateAtlasStats();
        $statsByUser = $stats['byUser'];
        $statsByEmail = $stats['byEmail'];

        $totalWorkedMin = 0.0;
        $totalApprovedMin = 0.0;
        $totalPendingMin = 0.0;
        $totalRejectedMin = 0.0;
        $totalTasks = 0;

        $workerRows = $workers->map(function (Partner $w) use (
            $statsByUser,
            $statsByEmail,
            &$totalWorkedMin,
            &$totalApprovedMin,
            &$totalPendingMin,
            &$totalRejectedMin,
            &$totalTasks
        ) {
            $emailKey = strtolower(trim((string) $w->email));
            $stat = ($w->user_id ? $statsByUser->get($w->user_id) : null)
                ?? ($emailKey !== '' ? $statsByEmail->get($emailKey) : null);

            $workedMin = (float) ($stat->total_minutes ?? 0);
            $approvedMin = (float) ($stat->approved_minutes ?? 0);
            $pendingMin = (float) ($stat->pending_minutes ?? 0);
            $rejectedMin = (float) ($stat->rejected_minutes ?? 0);
            $taskCount = (int) ($stat->task_count ?? 0);

            $totalWorkedMin += $workedMin;
            $totalApprovedMin += $approvedMin;
            $totalPendingMin += $pendingMin;
            $totalRejectedMin += $rejectedMin;
            $totalTasks += $taskCount;

            $approvedHours = round($approvedMin / 60, 2);
            $workerRate = (int) ($w->base_hourly_rate ?: Partner::COMMERCIAL_WORKER_HOURLY_RATE_IDR);

            return [
                'id' => $w->id,
                'mitra_id' => $w->mitra_id,
                'name' => $w->full_name,
                'email' => $w->email,
                'whatsapp_number' => $w->whatsapp_number,
                'status' => $w->status,
                'narration_language' => $w->narration_language ?: 'id',
                'worked_hours' => round($workedMin / 60, 2),
                'approved_hours' => $approvedHours,
                'pending_hours' => round($pendingMin / 60, 2),
                'rejected_hours' => round($rejectedMin / 60, 2),
                'task_count' => $taskCount,
                'hourly_rate_idr' => $workerRate,
                'estimated_income_idr' => (int) round(($approvedMin / 60) * $workerRate),
                'has_completed_onboarding' => (bool) ($w->user?->has_completed_onboarding ?? false),
            ];
        })->values();

        $approvedHours = round($totalApprovedMin / 60, 2);
        $workerPayoutIdr = (int) round(($totalApprovedMin / 60) * Partner::COMMERCIAL_WORKER_HOURLY_RATE_IDR);
        $ownerCommissionIdr = (int) round(($totalApprovedMin / 60) * Partner::BUSINESS_OWNER_COMMISSION_HOURLY_RATE_IDR);
        $mitraCommissionIdr = $business->mitra_partner_id
            ? (int) round(($totalApprovedMin / 60) * Partner::MITRA_COMMERCIAL_COMMISSION_HOURLY_RATE_IDR)
            : 0;

        return [
            'workers' => $workerRows,
            'summary' => [
                'workers_count' => $workerRows->count(),
                'active_workers_count' => $workerRows->where('status', Partner::STATUS_ACTIVE)->count(),
                'total_tasks' => $totalTasks,
                'total_worked_hours' => round($totalWorkedMin / 60, 2),
                'total_approved_hours' => $approvedHours,
                'total_pending_hours' => round($totalPendingMin / 60, 2),
                'total_rejected_hours' => round($totalRejectedMin / 60, 2),
                'worker_payout_idr' => $workerPayoutIdr,
                'owner_commission_idr' => $ownerCommissionIdr,
                'total_owner_package_idr' => $workerPayoutIdr + $ownerCommissionIdr,
                'mitra_commission_idr' => $mitraCommissionIdr,
            ],
        ];
    }

    public function getMitraBusinessesData(Partner $mitra): array
    {
        $businesses = Business::query()
            ->with(['owner:id,full_name,email,whatsapp_number,referral_code,mitra_id'])
            ->where('mitra_partner_id', $mitra->id)
            ->orderByDesc('created_at')
            ->get();

        $totalWorkers = 0;
        $totalApprovedHours = 0.0;
        $totalMitraCommissionIdr = 0;
        $totalPackageIdr = 0;

        $rows = $businesses->map(function (Business $biz) use (
            &$totalWorkers,
            &$totalApprovedHours,
            &$totalMitraCommissionIdr,
            &$totalPackageIdr
        ) {
            $data = $this->getBusinessDashboardData($biz);
            $s = $data['summary'];

            $totalWorkers += $s['workers_count'];
            $totalApprovedHours += $s['total_approved_hours'];
            $totalMitraCommissionIdr += $s['mitra_commission_idr'];
            $package90k = $s['worker_payout_idr'] + $s['owner_commission_idr'] + $s['mitra_commission_idr'];
            $totalPackageIdr += $package90k;

            return [
                'business' => $biz,
                'workers' => $data['workers'],
                'summary' => $s,
                'total_package_90k_idr' => $package90k,
            ];
        })->values();

        return [
            'businesses' => $rows,
            'summary' => [
                'total_businesses' => $rows->count(),
                'total_commercial_workers' => $totalWorkers,
                'total_approved_hours' => round($totalApprovedHours, 2),
                'total_mitra_commission_idr' => $totalMitraCommissionIdr,
                'total_package_idr' => $totalPackageIdr,
            ],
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
}
