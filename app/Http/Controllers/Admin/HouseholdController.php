<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Household;
use App\Services\HouseholdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HouseholdController extends Controller
{
    public function index(Request $request, HouseholdService $service): View
    {
        $filters = [
            'status' => $request->string('status')->toString(),
            'province' => $request->string('province')->toString(),
            'city' => $request->string('city')->toString(),
            'search' => $request->string('search')->toString(),
        ];

        $data = $service->getDashboardData($filters);

        return view('admin.households.index', [
            'households' => $data['households'],
            'summary' => $data['summary'],
            'provinces' => $data['provinces'],
            'cities' => $data['cities'],
            'filters' => $filters,
        ]);
    }

    public function updateQuota(Request $request, Household $household): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'quota_hours' => ['required', 'numeric', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $household->update([
            'name' => trim($data['name']),
            'quota_hours' => round((float) $data['quota_hours'], 2),
            'notes' => isset($data['notes']) && trim($data['notes']) !== '' ? trim($data['notes']) : null,
        ]);

        return back()->with('success', __('households.messages.quota_updated', ['code' => $household->code]));
    }

    public function exportCsv(Request $request, HouseholdService $service): StreamedResponse
    {
        $filters = [
            'status' => $request->string('status')->toString(),
            'province' => $request->string('province')->toString(),
            'city' => $request->string('city')->toString(),
            'search' => $request->string('search')->toString(),
        ];

        $data = $service->getDashboardData($filters);
        $filename = 'household-gps-mapping-'.now('Asia/Makassar')->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                __('households.csv.code'),
                __('households.csv.name'),
                __('households.csv.province'),
                __('households.csv.city'),
                __('households.csv.district'),
                __('households.csv.address'),
                __('households.csv.latitude'),
                __('households.csv.longitude'),
                __('households.csv.workers_count'),
                __('households.csv.workers_list'),
                __('households.csv.approved_hours'),
                __('households.csv.quota_hours'),
                __('households.csv.remaining_hours'),
                __('households.csv.status'),
            ]);

            $hourShort = __('households.map.hour_short');
            foreach ($data['households'] as $row) {
                $workerNames = collect($row['workers'])->map(fn ($w) => "{$w['name']} ({$w['approved_hours']}{$hourShort})")->implode('; ');
                fputcsv($out, [
                    $row['code'],
                    $row['name'],
                    $row['province'],
                    $row['city'],
                    $row['district'] ?? '',
                    $row['address'],
                    $row['latitude'],
                    $row['longitude'],
                    $row['workers_count'],
                    $workerNames,
                    $row['approved_hours'],
                    $row['quota_hours'],
                    $row['remaining_hours'],
                    $row['status_label'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
