<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\PaymentCycle;
use App\Models\PaymentCycleEntry;
use App\Services\ActivityLogger;
use App\Services\PaymentCycleCsvImporter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManagePaymentsController extends Controller
{
    public const DEFAULT_WORKER_RATE_IDR = 60000;

    public function index(Request $request)
    {
        $cycles = PaymentCycle::orderByDesc('period_end')->orderByDesc('id')->get();
        $requestedCycleId = $request->integer('cycle_id');
        $activeCycle = $requestedCycleId
            ? ($cycles->firstWhere('id', $requestedCycleId) ?? $cycles->first())
            : $cycles->first();

        $allRows = $activeCycle ? $this->buildCycleRows($activeCycle) : collect();

        $parentOptions = $this->extractParentOptions($allRows);

        $filters = [
            'tab' => $request->input('tab') === 'pending' ? 'pending' : 'all',
            'search' => trim((string) $request->input('search', '')),
            'account_type' => (string) $request->input('account_type', 'all'),
            'parent_id' => (string) $request->input('parent_id', ''),
            'pay_status' => (string) $request->input('pay_status', 'all'),
            'sort' => (string) $request->input('sort', 'default'),
            'dir' => strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc',
            'per_page' => (string) $request->input('per_page', '100'),
        ];

        $filteredRows = $this->applyFiltersAndSorting($allRows, $filters);

        $filteredSummary = [
            'count' => $filteredRows->count(),
            'billable_hours' => round((float) $filteredRows->sum('billable_hours'), 2),
            'rejected_hours' => round((float) $filteredRows->sum('rejected_hours'), 2),
            'not_checked_hours' => round((float) $filteredRows->sum('not_checked_hours'), 2),
            'total_hours' => round((float) $filteredRows->sum('total_hours'), 2),
            'recordings_count' => (int) $filteredRows->sum('recordings_count'),
            'amount_to_pay_idr' => (int) $filteredRows->sum('amount_to_pay_idr'),
            'estimated_pending_idr' => (int) $filteredRows->sum('estimated_pending_idr'),
            'paid_count' => $filteredRows->where('is_paid', true)->count(),
            'paid_amount_idr' => (int) $filteredRows->where('is_paid', true)->sum('amount_to_pay_idr'),
            'auto_created_count' => $filteredRows->where('was_auto_created', true)->count(),
        ];

        $cycleTotals = $this->buildCycleSummary($allRows, $activeCycle);

        $perPage = $filters['per_page'];
        if ($perPage === 'all') {
            $paginatedRows = null;
            $displayRows = $filteredRows;
        } else {
            $size = in_array((int) $perPage, [50, 100, 250, 500], true) ? (int) $perPage : 100;
            $page = max(1, $request->integer('page', 1));
            $paginatedRows = new LengthAwarePaginator(
                $filteredRows->forPage($page, $size)->values(),
                $filteredRows->count(),
                $size,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            $displayRows = collect($paginatedRows->items());
        }

        $hasActiveFilter = $filters['search'] !== ''
            || $filters['account_type'] !== 'all'
            || $filters['parent_id'] !== ''
            || $filters['pay_status'] !== 'all';

        $pendingRows = $allRows->filter(fn ($r) => (float) $r['not_checked_hours'] > 0.0001);

        $categoryCounts = [
            'all' => $allRows->count(),
            'direct_worker' => $allRows->where('account_category', 'direct_worker')->count(),
            'under_mitra' => $allRows->whereIn('account_category', ['under_mitra', 'under_main_account'])->count(),
            'mitra' => $allRows->filter(fn ($r) => $r['partner_role'] === Partner::ROLE_MITRA || $r['parent_role'] === Partner::ROLE_MITRA)->count(),
            'main_account' => $allRows->filter(fn ($r) => $r['partner_role'] === Partner::ROLE_MAIN_ACCOUNT || $r['parent_role'] === Partner::ROLE_MAIN_ACCOUNT)->count(),
            'rekruter' => $allRows->filter(fn ($r) => $r['partner_role'] === Partner::ROLE_REKRUTER || ! empty($r['recruiter_partner_id']))->count(),
            'auto_created' => $allRows->where('was_auto_created', true)->count(),
            'unpaid' => $allRows->where('is_paid', false)->count(),
            'paid' => $allRows->where('is_paid', true)->count(),
            'pending_count' => $pendingRows->count(),
            'pending_hours' => round((float) $pendingRows->sum('not_checked_hours'), 2),
            'pending_estimated_idr' => (int) $pendingRows->sum('estimated_pending_idr'),
        ];

        $viewData = compact(
            'cycles',
            'activeCycle',
            'displayRows',
            'paginatedRows',
            'filters',
            'hasActiveFilter',
            'filteredSummary',
            'cycleTotals',
            'parentOptions',
            'categoryCounts',
        );

        if ($request->boolean('partial') && $activeCycle) {
            return response()->json([
                'html' => view('payments.partials.results', $viewData)->render(),
                'allPageIds' => $displayRows->pluck('entry_id')->filter()->values()->all(),
                'filteredCount' => $filteredSummary['count'],
                'hasActiveFilter' => $hasActiveFilter,
            ]);
        }

        return view('payments.manage', $viewData);
    }

    public function importCsv(Request $request, PaymentCycleCsvImporter $importer)
    {
        $uploaded = $request->file('excel_file') ?? $request->file('csv_file');
        if ($uploaded) {
            $request->files->set('excel_file', $uploaded);
        }

        $validated = $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:20480'],
            'cycle_name' => ['nullable', 'string', 'max:120'],
            'sheet_name' => ['nullable', 'string', 'max:120'],
            'worker_rate_idr' => ['nullable', 'integer', 'min:1000', 'max:1000000'],
            'revenue_idr' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $lock = Cache::lock('payments:import:' . ($request->user()?->id ?? 'guest'), 60);
        if (! $lock->get()) {
            return redirect()
                ->route('payments.manage')
                ->with('error', 'Upload Excel sebelumnya masih diproses. Mohon tunggu sebentar lalu refresh halaman.');
        }

        try {
            $cycle = $importer->import(
                file: $request->file('excel_file'),
                cycleName: $validated['cycle_name'] ?? null,
                workerRateIdr: (int) ($validated['worker_rate_idr'] ?? self::DEFAULT_WORKER_RATE_IDR),
                overrideRevenueIdr: isset($validated['revenue_idr']) ? (int) $validated['revenue_idr'] : null,
                userId: $request->user()?->id,
                preferredSheet: $validated['sheet_name'] ?? null,
            );

            $totalEntries = $cycle->entries()->count();
            $autoCreated = $cycle->entries()->where('was_auto_created', true)->count();

            try {
                ActivityLogger::log(
                    'payment_cycle.import',
                    "Mengimpor Excel '{$cycle->name}' ({$totalEntries} akun, {$autoCreated} akun baru otomatis dibuat DB, Total Bayar Rp " . number_format($cycle->total_pay_idr, 0, ',', '.') . ').'
                );
            } catch (\Throwable $logError) {
                Log::warning('ActivityLogger failed after payment cycle import.', ['error' => $logError->getMessage()]);
            }

            $msg = "Berhasil mengimpor {$cycle->name} dari sheet \"{$cycle->source_label}\" ({$totalEntries} akun).";
            if ($autoCreated > 0) {
                $msg .= " {$autoCreated} akun yang belum ada di database otomatis dibuat dengan tanda Akun Baru (Auto DB).";
            }

            return redirect()
                ->route('payments.manage', ['cycle_id' => $cycle->id])
                ->with('success', $msg);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Payment cycle Excel import failed', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        } finally {
            $lock->release();
        }
    }

    public function updateCycleFinancials(Request $request, PaymentCycle $cycle)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'client_billable_hours' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'client_rate_usd' => ['required', 'numeric', 'min:0', 'max:1000'],
            'revenue_idr' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'usd_to_idr_rate' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $clientHours = round((float) $validated['client_billable_hours'], 2);
        $clientRateUsd = round((float) $validated['client_rate_usd'], 2);
        $clientTotalUsd = round($clientHours * $clientRateUsd, 2);

        $revenueIdr = isset($validated['revenue_idr']) ? (int) $validated['revenue_idr'] : 0;
        $kurs = isset($validated['usd_to_idr_rate']) ? (float) $validated['usd_to_idr_rate'] : null;

        if ($revenueIdr <= 0 && $kurs && $clientTotalUsd > 0) {
            $revenueIdr = (int) round($clientTotalUsd * $kurs);
        } elseif ($revenueIdr > 0 && $clientTotalUsd > 0 && ! $kurs) {
            $kurs = round($revenueIdr / $clientTotalUsd, 2);
        }

        $cycle->update([
            'name' => $validated['name'],
            'client_billable_hours' => $clientHours,
            'client_rate_usd' => $clientRateUsd,
            'client_total_usd' => $clientTotalUsd,
            'usd_to_idr_rate' => $kurs,
            'revenue_idr' => $revenueIdr,
        ]);

        return redirect()
            ->route('payments.manage', ['cycle_id' => $cycle->id])
            ->with('success', "Ringkasan finansial {$cycle->name} diperbarui.");
    }

    public function updateRates(Request $request, PaymentCycle $cycle)
    {
        $validated = $request->validate([
            'scope' => ['required', 'in:parent,entries'],
            'rate_idr' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'parent_id' => ['required_if:scope,parent', 'nullable', 'string'],
            'entry_ids' => ['required_if:scope,entries', 'nullable', 'array', 'min:1'],
            'entry_ids.*' => ['integer', 'exists:payment_cycle_entries,id'],
        ]);

        $newRate = (int) $validated['rate_idr'];

        $updatedCount = DB::transaction(function () use ($validated, $cycle, $newRate) {
            if ($validated['scope'] === 'parent') {
                $parentId = (string) $validated['parent_id'];
                $entries = $cycle->entries()
                    ->with(['partner', 'atlasWorker.user.partner'])
                    ->get()
                    ->filter(function (PaymentCycleEntry $entry) use ($parentId) {
                        $partner = $entry->partner ?? $entry->atlasWorker?->user?->partner;
                        if (! $partner) {
                            return false;
                        }
                        return (string) $partner->id === $parentId || (string) $partner->mitra_parent_id === $parentId;
                    });
            } else {
                $entries = $cycle->entries()
                    ->whereIn('id', $validated['entry_ids'] ?? [])
                    ->get();
            }

            foreach ($entries as $entry) {
                $entry->update([
                    'hourly_rate_idr' => $newRate,
                    'amount_to_pay_idr' => (int) round((float) $entry->billable_hours * $newRate),
                ]);
            }

            $cycle->recalculateTotalPay();

            return $entries->count();
        });

        if ($updatedCount === 0) {
            return back()->with('error', 'Tidak ada akun yang cocok untuk diubah rate-nya.');
        }

        ActivityLogger::log(
            'payment_cycle.update_rates',
            "Mengubah tarif {$updatedCount} akun pada cycle '{$cycle->name}' menjadi Rp " . number_format($newRate, 0, ',', '.') . '/jam.'
        );

        return back()->with('success', "Tarif {$updatedCount} akun berhasil diubah menjadi Rp " . number_format($newRate, 0, ',', '.') . '/jam dan total bayar diperbarui.');
    }

    public function updatePaymentStatus(Request $request)
    {
        $validated = $request->validate([
            'entry_ids' => ['required', 'array', 'min:1'],
            'entry_ids.*' => ['integer', 'exists:payment_cycle_entries,id'],
            'status' => ['required', 'in:paid,unpaid'],
        ]);

        $isPaid = $validated['status'] === 'paid';
        if ($isPaid && ! app(\App\Services\MainAccountMode::class)->enabled()) {
            $cycleIds = PaymentCycleEntry::whereIn('id', $validated['entry_ids'])->pluck('payment_cycle_id');
            foreach (PaymentCycle::whereIn('id', $cycleIds)->get() as $cycle) {
                $held = $this->buildCycleRows($cycle)->contains(
                    fn (array $row) => $row['payment_held'] && in_array($row['entry_id'], $validated['entry_ids'])
                );

                if ($held) {
                    return back()->with('error', 'Pilihan memuat pembayaran yang sedang ditahan untuk pemeriksaan rekening.');
                }
            }
        }

        $updated = PaymentCycleEntry::whereIn('id', $validated['entry_ids'])->update([
            'is_paid' => $isPaid,
            'paid_at' => $isPaid ? now() : null,
            'paid_by' => $isPaid ? $request->user()?->id : null,
        ]);

        $label = $isPaid ? 'Sudah Dibayar' : 'Belum Dibayar';

        return back()->with('success', "{$updated} akun ditandai {$label}.");
    }

    public function destroyCycle(PaymentCycle $cycle)
    {
        $name = $cycle->name;
        $cycle->delete();

        ActivityLogger::log('payment_cycle.delete', "Menghapus payment cycle '{$name}'.");

        return redirect()
            ->route('payments.manage')
            ->with('success', "Payment cycle '{$name}' berhasil dihapus.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $cycles = PaymentCycle::orderByDesc('period_end')->orderByDesc('id')->get();
        $activeCycle = $request->integer('cycle_id')
            ? ($cycles->firstWhere('id', $request->integer('cycle_id')) ?? $cycles->first())
            : $cycles->first();

        $allRows = $activeCycle ? $this->buildCycleRows($activeCycle) : collect();

        $filters = [
            'tab' => $request->input('tab') === 'pending' ? 'pending' : 'all',
            'search' => trim((string) $request->input('search', '')),
            'account_type' => (string) $request->input('account_type', 'all'),
            'parent_id' => (string) $request->input('parent_id', ''),
            'pay_status' => (string) $request->input('pay_status', 'all'),
            'sort' => (string) $request->input('sort', 'default'),
            'dir' => strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc',
        ];

        $rows = $this->applyFiltersAndSorting($allRows, $filters);
        $variant = $request->input('variant', 'sheet');
        if ($rows->contains('payment_held', true)) {
            $rows = $rows->reject(fn (array $row) => $row['payment_held']);
            if ($rows->isEmpty()) {
                return redirect()->route('payments.manage', $request->query())
                    ->with('error', 'Pembayaran yang dipilih sedang ditahan untuk pemeriksaan rekening.');
            }
        }

        $slug = $activeCycle ? str()->slug($activeCycle->name) : 'pembayaran';
        $tabSuffix = $filters['tab'] === 'pending' ? '_pending' : '';
        $filename = "pembayaran_{$slug}{$tabSuffix}_{$variant}_" . now('Asia/Makassar')->format('Ymd_His') . '.xlsx';

        $spreadsheet = $this->buildPaymentSpreadsheet($rows, $variant, $activeCycle, $filters);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildPaymentSpreadsheet(Collection $rows, string $variant, ?PaymentCycle $activeCycle, array $filters): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($variant === 'bank' ? 'Rekap Rekening' : 'Laporan Pembayaran');
        $sheet->getDefaultRowDimension()->setRowHeight(21);

        $isBank = $variant === 'bank';
        $parentHeader = app(\App\Services\MainAccountMode::class)->enabled()
            ? 'Mitra / Main Account Induk'
            : 'Mitra Induk';

        $headers = $isBank
            ? [
                'No',
                'Worker email',
                'Nama Partner',
                'ID KMK',
                'Kategori Akun',
                'Akun Auto DB',
                $parentHeader,
                'Metode / Bank',
                'No. Rekening / AirTM',
                'Pemilik Rekening',
                'Billable hours',
                'Rate/Jam (IDR)',
                'Yang Perlu dibayarkan (IDR)',
                'Status Pembayaran',
            ]
            : [
                'No',
                'Worker email',
                'Billable hours (to be paid)',
                'Rejected hours',
                'Not checked yet (hours)',
                'Total hours',
                'Recordings',
                'Yang Perlu dibayarkan (IDR)',
            ];

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $cycleTitle = $activeCycle ? $activeCycle->name : 'Semua Cycle';
        $reportTitle = ($isBank ? 'Rekap Rekening Pembayaran' : 'Laporan Pembayaran') . ' — ' . $cycleTitle;

        $activeFilterTags = [];
        if ($filters['tab'] === 'pending') {
            $activeFilterTags[] = 'Tab: Pending';
        }
        if ($filters['search'] !== '') {
            $activeFilterTags[] = 'Cari: ' . $filters['search'];
        }
        if ($filters['account_type'] !== 'all') {
            $activeFilterTags[] = 'Kategori: ' . $filters['account_type'];
        }
        if ($filters['pay_status'] !== 'all') {
            $activeFilterTags[] = 'Status: ' . strtoupper($filters['pay_status']);
        }
        if ($filters['sort'] !== 'default') {
            $activeFilterTags[] = 'Urut: ' . $filters['sort'] . ' (' . strtoupper($filters['dir']) . ')';
        }
        $filterDesc = $activeFilterTags ? implode(' | ', $activeFilterTags) : 'Semua Data';

        $sheet->setCellValue('A1', $reportTitle);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue(
            'A2',
            'Diekspor: ' . now('Asia/Makassar')->format('d M Y H:i') . ' WITA   |   Jumlah Data: ' . $rows->count() . ' akun   |   Filter: ' . $filterDesc
        );
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['size' => 9.5, 'color' => ['rgb' => '64748B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(19);
        $sheet->getRowDimension(3)->setRowHeight(8);

        $headerRow = 4;
        foreach ($headers as $idx => $heading) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $heading);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']]],
        ]);
        $sheet->getStyle("A{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($headerRow)->setRowHeight(28);
        $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$headerRow}");
        $sheet->freezePane('A5');

        $rightCols = $isBank ? ['K', 'L', 'M'] : ['C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($rightCols as $col) {
            $sheet->getStyle("{$col}{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        if ($isBank) {
            $sheet->getStyle("N{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $startRow = 5;
        $currentRow = $startRow;
        foreach ($rows->values() as $idx => $r) {
            $no = $idx + 1;
            if ($isBank) {
                $parentText = $r['parent_name']
                    ? ($r['parent_name'] . ($r['parent_mitra_id'] ? " ({$r['parent_mitra_id']})" : ''))
                    : '-';
                $statusText = $r['is_paid'] ? 'Paid' : 'Unpaid';

                $sheet->setCellValue("A{$currentRow}", $no);
                $sheet->setCellValue("B{$currentRow}", (string) $r['worker_email']);
                $sheet->setCellValue("C{$currentRow}", (string) ($r['partner_name'] ?? '-'));
                $sheet->setCellValueExplicit("D{$currentRow}", (string) ($r['mitra_id'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("E{$currentRow}", (string) $r['account_category_label']);
                $sheet->setCellValue("F{$currentRow}", $r['was_auto_created'] ? 'Akun Baru (Auto DB)' : 'Sudah Ada');
                $sheet->setCellValue("G{$currentRow}", $parentText);
                $sheet->setCellValue("H{$currentRow}", (string) ($r['bank_name'] ?? '-'));
                $sheet->setCellValueExplicit("I{$currentRow}", (string) ($r['bank_account_number'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("J{$currentRow}", (string) ($r['bank_account_owner'] ?? '-'));
                $sheet->setCellValue("K{$currentRow}", round((float) $r['billable_hours'], 2));
                $sheet->setCellValue("L{$currentRow}", (int) round((float) $r['hourly_rate_idr']));
                $sheet->setCellValue("M{$currentRow}", (int) round((float) $r['amount_to_pay_idr']));
                $sheet->setCellValue("N{$currentRow}", $statusText);

                $sheet->getStyle("K{$currentRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("L{$currentRow}:M{$currentRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                $sheet->getStyle("N{$currentRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => $r['is_paid'] ? '065F46' : '92400E']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $r['is_paid'] ? 'D1FAE5' : 'FEF3C7']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            } else {
                $sheet->setCellValue("A{$currentRow}", $no);
                $sheet->setCellValue("B{$currentRow}", (string) $r['worker_email']);
                $sheet->setCellValue("C{$currentRow}", round((float) $r['billable_hours'], 2));
                $sheet->setCellValue("D{$currentRow}", round((float) $r['rejected_hours'], 2));
                $sheet->setCellValue("E{$currentRow}", round((float) $r['not_checked_hours'], 2));
                $sheet->setCellValue("F{$currentRow}", round((float) $r['total_hours'], 2));
                $sheet->setCellValue("G{$currentRow}", (int) $r['recordings_count']);
                $sheet->setCellValue("H{$currentRow}", (int) round((float) $r['amount_to_pay_idr']));

                $sheet->getStyle("C{$currentRow}:F{$currentRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("G{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("H{$currentRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            }

            $bgHex = ($idx % 2 === 1) ? 'F8FAFC' : 'FFFFFF';
            $styleRange = $isBank ? "A{$currentRow}:M{$currentRow}" : "A{$currentRow}:H{$currentRow}";
            $sheet->getStyle($styleRange)->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgHex]],
            ]);
            $sheet->getStyle("A{$currentRow}:{$lastCol}{$currentRow}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $currentRow++;
        }

        if ($rows->isNotEmpty()) {
            $endDataRow = $currentRow - 1;
            $sheet->setCellValue("A{$currentRow}", '');
            $sheet->setCellValue("B{$currentRow}", 'TOTAL (' . $rows->count() . ' akun)');
            if ($isBank) {
                $sheet->setCellValue("K{$currentRow}", "=SUM(K{$startRow}:K{$endDataRow})");
                $sheet->setCellValue("M{$currentRow}", "=SUM(M{$startRow}:M{$endDataRow})");
                $sheet->getStyle("K{$currentRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("M{$currentRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            } else {
                foreach (['C', 'D', 'E', 'F'] as $hCol) {
                    $sheet->setCellValue("{$hCol}{$currentRow}", "=SUM({$hCol}{$startRow}:{$hCol}{$endDataRow})");
                    $sheet->getStyle("{$hCol}{$currentRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                }
                $sheet->setCellValue("G{$currentRow}", "=SUM(G{$startRow}:G{$endDataRow})");
                $sheet->getStyle("G{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->setCellValue("H{$currentRow}", "=SUM(H{$startRow}:H{$endDataRow})");
                $sheet->getStyle("H{$currentRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            }

            $sheet->getStyle("A{$currentRow}:{$lastCol}{$currentRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '334155']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '334155']],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(25);
        }

        foreach (range(1, count($headers)) as $colIdx) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);

        return $spreadsheet;
    }

    private function buildCycleRows(PaymentCycle $cycle): Collection
    {
        $entries = $cycle->entries()
            ->with(['partner.mitraParent', 'partner.recruiter', 'atlasWorker.user.partner.mitraParent', 'atlasWorker.user.partner.recruiter'])
            ->get();

        $unlinkedEmails = $entries
            ->filter(fn (PaymentCycleEntry $e) => ! $e->partner_id)
            ->pluck('worker_email')
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->unique()
            ->values();

        $fallbackPartners = $unlinkedEmails->isNotEmpty()
            ? Partner::with(['mitraParent', 'recruiter'])
                ->whereIn(DB::raw('LOWER(email)'), $unlinkedEmails->all())
                ->get()
                ->keyBy(fn (Partner $p) => strtolower((string) $p->email))
            : collect();

        return $entries->map(function (PaymentCycleEntry $entry) use ($fallbackPartners) {
            $email = strtolower(trim($entry->worker_email));
            $partner = $entry->partner
                ?? $entry->atlasWorker?->user?->partner
                ?? $fallbackPartners->get($email);

            return $this->formatUnifiedRow($entry, $partner);
        });
    }

    private function formatUnifiedRow(PaymentCycleEntry $entry, ?Partner $partner): array
    {
        $parent = $partner?->mitraParent;
        $mainAccountEnabled = app(\App\Services\MainAccountMode::class)->enabled();
        $paymentHeld = ! $mainAccountEnabled && ! $entry->is_paid
            && $parent?->partner_role === Partner::ROLE_MAIN_ACCOUNT;
        $historical = $entry->is_paid || $entry->cycle?->journal_posted_at !== null;
        $role = $historical ? $partner?->partner_role : $partner?->effectiveRole();

        if (! $mainAccountEnabled && ! $historical
            && ($parent?->partner_role === Partner::ROLE_MAIN_ACCOUNT || $partner?->partner_role === Partner::ROLE_MAIN_ACCOUNT)) {
            $parent = null;
        }
        $parentRole = $parent ? strtolower(trim((string) $parent->partner_role)) : null;

        if (! $partner) {
            $accountCategory = 'unmatched';
            $accountCategoryLabel = 'Belum Di-Link DB';
        } elseif ($parent) {
            $accountCategory = $parentRole === Partner::ROLE_MAIN_ACCOUNT ? 'under_main_account' : 'under_mitra';
            $accountCategoryLabel = $parentRole === Partner::ROLE_MAIN_ACCOUNT ? 'Sub Main Account' : 'Under Mitra';
        } elseif ($role === Partner::ROLE_MITRA) {
            $accountCategory = 'mitra';
            $accountCategoryLabel = 'Mitra';
        } elseif ($role === Partner::ROLE_MAIN_ACCOUNT) {
            $accountCategory = 'main_account';
            $accountCategoryLabel = 'Main Account';
        } elseif ($role === Partner::ROLE_REKRUTER) {
            $accountCategory = 'rekruter';
            $accountCategoryLabel = 'Rekruter';
        } else {
            $accountCategory = 'direct_worker';
            $accountCategoryLabel = 'Worker Langsung';
        }

        $useParentBank = $parent && $parent->bypassesWorkerBankOnboarding();
        $bankHolder = $useParentBank ? $parent : $partner;
        $bankName = null;
        $bankNumber = null;
        $bankOwner = null;
        $bankSummary = null;

        if ($bankHolder && ! $paymentHeld) {
            $isAirtm = $bankHolder->payment_method === 'airtm';
            $bankName = $isAirtm ? 'AirTM' : ($bankHolder->bank_name ?: null);
            $bankNumber = $isAirtm ? $bankHolder->airtm_username : ($bankHolder->bank_account_number ?: null);
            $bankOwner = $bankHolder->bank_account_owner ?: $bankHolder->full_name;
            if ($bankName || $bankNumber) {
                $prefix = $useParentBank ? 'Rek. Induk: ' : '';
                $bankSummary = trim("{$prefix}{$bankName} {$bankNumber}");
            }
        }

        $hourlyRate = (int) ($entry->hourly_rate_idr ?: $entry->cycle?->worker_rate_idr ?: self::DEFAULT_WORKER_RATE_IDR);

        return [
            'entry_id' => $entry->id,
            'atlas_worker_id' => $entry->atlas_worker_id,
            'worker_email' => $entry->worker_email,
            'billable_hours' => (float) $entry->billable_hours,
            'hourly_rate_idr' => $hourlyRate,
            'rejected_hours' => (float) $entry->rejected_hours,
            'not_checked_hours' => (float) $entry->not_checked_hours,
            'total_hours' => (float) $entry->total_hours,
            'approved_share' => (float) $entry->approved_share,
            'recordings_count' => (int) $entry->recordings_count,
            'main_rejection_reason' => $entry->main_rejection_reason,
            'on_list_now' => $entry->on_list_now ?: 'Yes',
            'removed_from_program' => $entry->removed_from_program,
            'amount_to_pay_idr' => (int) $entry->amount_to_pay_idr,
            'estimated_pending_idr' => (int) round((float) $entry->not_checked_hours * $hourlyRate),
            'was_auto_created' => (bool) $entry->was_auto_created,
            'is_paid' => (bool) $entry->is_paid,
            'payment_held' => $paymentHeld,
            'paid_at' => $entry->paid_at?->timezone('Asia/Makassar')->format('d M Y H:i'),
            'partner_id' => $partner?->id,
            'mitra_id' => $partner?->mitra_id,
            'partner_name' => $partner?->full_name,
            'partner_role' => $role,
            'recruiter_partner_id' => $partner?->recruiter_partner_id,
            'account_category' => $accountCategory,
            'account_category_label' => $accountCategoryLabel,
            'parent_id' => $parent?->id,
            'parent_name' => $parent?->full_name,
            'parent_mitra_id' => $parent?->mitra_id,
            'parent_role' => $parentRole,
            'bank_name' => $bankName,
            'bank_account_number' => $bankNumber,
            'bank_account_owner' => $bankOwner,
            'bank_summary' => $paymentHeld ? 'Pembayaran ditahan' : $bankSummary,
            'sort_order' => (int) $entry->sort_order,
        ];
    }

    private function extractParentOptions(Collection $rows): Collection
    {
        $parents = [];

        foreach ($rows as $row) {
            if ($row['parent_id']) {
                $pid = $row['parent_id'];
                $parents[$pid] ??= [
                    'id' => $pid,
                    'name' => $row['parent_name'] ?? 'Tanpa Nama',
                    'mitra_id' => $row['parent_mitra_id'] ?? '',
                    'role' => $row['parent_role'] ?? 'mitra',
                    'count' => 0,
                ];
                $parents[$pid]['count']++;
            } elseif (in_array($row['partner_role'], [Partner::ROLE_MITRA, Partner::ROLE_MAIN_ACCOUNT], true) && $row['partner_id']) {
                $pid = $row['partner_id'];
                $parents[$pid] ??= [
                    'id' => $pid,
                    'name' => $row['partner_name'] ?? 'Tanpa Nama',
                    'mitra_id' => $row['mitra_id'] ?? '',
                    'role' => $row['partner_role'],
                    'count' => 0,
                ];
                $parents[$pid]['count']++;
            }
        }

        return collect($parents)->sortBy('name')->values();
    }

    private function applyFiltersAndSorting(Collection $rows, array $filters): Collection
    {
        $filtered = $rows->filter(function (array $row) use ($filters) {
            if ($filters['search'] !== '') {
                $needle = mb_strtolower($filters['search']);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $row['worker_email'],
                    $row['partner_name'],
                    $row['mitra_id'],
                    $row['parent_name'],
                    $row['parent_mitra_id'],
                    $row['bank_summary'],
                    $row['main_rejection_reason'],
                ])));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            switch ($filters['account_type']) {
                case 'direct_worker':
                    if ($row['account_category'] !== 'direct_worker') {
                        return false;
                    }
                    break;
                case 'under_mitra':
                    if (! in_array($row['account_category'], ['under_mitra', 'under_main_account'], true)) {
                        return false;
                    }
                    break;
                case 'mitra':
                    if ($row['partner_role'] !== Partner::ROLE_MITRA && $row['parent_role'] !== Partner::ROLE_MITRA) {
                        return false;
                    }
                    break;
                case 'main_account':
                    if ($row['partner_role'] !== Partner::ROLE_MAIN_ACCOUNT && $row['parent_role'] !== Partner::ROLE_MAIN_ACCOUNT) {
                        return false;
                    }
                    break;
                case 'rekruter':
                    if ($row['partner_role'] !== Partner::ROLE_REKRUTER && empty($row['recruiter_partner_id'])) {
                        return false;
                    }
                    break;
                case 'auto_created':
                    if (! $row['was_auto_created']) {
                        return false;
                    }
                    break;
            }

            if ($filters['parent_id'] !== '') {
                $pid = $filters['parent_id'];
                if ($row['parent_id'] !== $pid && $row['partner_id'] !== $pid) {
                    return false;
                }
            }

            if (($filters['tab'] ?? 'all') === 'pending' && (float) $row['not_checked_hours'] <= 0.0001) {
                return false;
            }

            if ($filters['pay_status'] === 'paid' && ! $row['is_paid']) {
                return false;
            } elseif ($filters['pay_status'] === 'unpaid' && $row['is_paid']) {
                return false;
            }

            return true;
        });

        $sort = $filters['sort'];
        $desc = $filters['dir'] === 'desc';

        $allowedSorts = [
            'worker_email',
            'bank_account_number',
            'billable_hours',
            'rejected_hours',
            'not_checked_hours',
            'total_hours',
            'recordings_count',
            'amount_to_pay_idr',
            'estimated_pending_idr',
        ];

        if ($sort === 'bank_account_number') {
            $filtered = $filtered->sort(function (array $a, array $b) use ($desc) {
                $valA = trim((string) ($a['bank_account_number'] ?? ''));
                $valB = trim((string) ($b['bank_account_number'] ?? ''));

                if ($valA === '' && $valB === '') {
                    return strnatcasecmp((string) $a['worker_email'], (string) $b['worker_email']);
                }
                if ($valA === '') {
                    return 1;
                }
                if ($valB === '') {
                    return -1;
                }

                $cmp = strnatcasecmp($valA, $valB);
                if ($cmp === 0) {
                    $cmp = strnatcasecmp((string) ($a['bank_name'] ?? ''), (string) ($b['bank_name'] ?? ''));
                }

                return $desc ? -$cmp : $cmp;
            });
        } elseif (in_array($sort, $allowedSorts, true)) {
            $filtered = $desc
                ? $filtered->sortByDesc($sort, SORT_NATURAL | SORT_FLAG_CASE)
                : $filtered->sortBy($sort, SORT_NATURAL | SORT_FLAG_CASE);
        } elseif (($filters['tab'] ?? 'all') === 'pending') {
            $filtered = $filtered->sortByDesc('not_checked_hours');
        } else {
            $filtered = $filtered->sortBy('sort_order');
        }

        return $filtered->values();
    }

    private function buildCycleSummary(Collection $allRows, ?PaymentCycle $cycle): array
    {
        $totalPayIdr = $cycle ? (int) $cycle->total_pay_idr : 0;
        $revenueIdr = $cycle ? (int) $cycle->revenue_idr : 0;
        $omzetIdr = $revenueIdr > 0 ? ($revenueIdr - $totalPayIdr) : 0;
        $bagiEmpatIdr = $revenueIdr > 0 ? ($omzetIdr / 4) : 0;

        return [
            'worker_count' => $allRows->count(),
            'billable_hours' => round((float) $allRows->sum('billable_hours'), 2),
            'client_billable_hours' => $cycle ? (float) $cycle->client_billable_hours : 0.0,
            'client_rate_usd' => $cycle ? (float) $cycle->client_rate_usd : 4.50,
            'client_total_usd' => $cycle ? (float) $cycle->client_total_usd : 0.0,
            'usd_to_idr_rate' => $cycle?->usd_to_idr_rate,
            'worker_rate_idr' => $cycle ? (int) $cycle->worker_rate_idr : self::DEFAULT_WORKER_RATE_IDR,
            'total_pay_idr' => $totalPayIdr,
            'revenue_idr' => $revenueIdr,
            'omzet_idr' => $omzetIdr,
            'bagi_4_idr' => $bagiEmpatIdr,
            'paid_count' => $allRows->where('is_paid', true)->count(),
            'paid_amount_idr' => (int) $allRows->where('is_paid', true)->sum('amount_to_pay_idr'),
            'auto_created_count' => $allRows->where('was_auto_created', true)->count(),
        ];
    }
}
