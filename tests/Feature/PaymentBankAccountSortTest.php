<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\PaymentCycle;
use App\Models\PaymentCycleEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PaymentBankAccountSortTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_manage_can_sort_by_bank_account_number_asc_and_desc_with_empty_last(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'has_completed_onboarding' => true]);

        $p2 = Partner::factory()->create([
            'partner_role' => Partner::ROLE_WORKER,
            'payment_method' => 'bank',
            'bank_name' => 'BCA',
            'bank_account_number' => '200300400',
            'status' => Partner::STATUS_ACTIVE,
        ]);
        $p1 = Partner::factory()->create([
            'partner_role' => Partner::ROLE_WORKER,
            'payment_method' => 'bank',
            'bank_name' => 'BRI',
            'bank_account_number' => '100200300',
            'status' => Partner::STATUS_ACTIVE,
        ]);
        $pAirtm = Partner::factory()->create([
            'partner_role' => Partner::ROLE_WORKER,
            'payment_method' => 'airtm',
            'airtm_username' => 'airtm_alpha',
            'bank_account_number' => null,
            'status' => Partner::STATUS_ACTIVE,
        ]);
        $pEmpty = Partner::factory()->create([
            'partner_role' => Partner::ROLE_WORKER,
            'payment_method' => 'bank',
            'bank_name' => null,
            'bank_account_number' => null,
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $cycle = PaymentCycle::create(['name' => 'Cycle Sort Test', 'period_start' => '2026-12-01', 'period_end' => '2026-12-15']);
        foreach ([$p2, $p1, $pAirtm, $pEmpty] as $idx => $p) {
            PaymentCycleEntry::create([
                'payment_cycle_id' => $cycle->id,
                'partner_id' => $p->id,
                'worker_email' => $p->user->email,
                'billable_hours' => 10,
                'amount_to_pay_idr' => 600000,
                'sort_order' => $idx + 1,
            ]);
        }

        $ascResponse = $this->actingAs($admin)
            ->get(route('payments.manage', ['cycle_id' => $cycle->id, 'sort' => 'bank_account_number', 'dir' => 'asc']))
            ->assertOk()
            ->assertSee('x-data="paymentManager()"', false)
            ->assertSee('No. Rekening (A-Z / 0-9)')
            ->assertSee('Total Bayar:')
            ->assertSee('Net Transfer:')
            ->assertSee('data-amount="600000"', false)
            ->assertSee('data-bank="bca"', false);

        $ascResponse->assertSeeInOrder([
            '100200300',
            '200300400',
            'airtm_alpha',
            $pEmpty->user->email,
        ]);

        $descResponse = $this->actingAs($admin)
            ->get(route('payments.manage', ['cycle_id' => $cycle->id, 'sort' => 'bank_account_number', 'dir' => 'desc']))
            ->assertOk();

        $descResponse->assertSeeInOrder([
            'airtm_alpha',
            '200300400',
            '100200300',
            $pEmpty->user->email,
        ]);

        // Dynamic filtered export: search '00300' should only export $p1 (100200300) and $p2 (200300400)
        $exportResponse = $this->actingAs($admin)
            ->get(route('payments.export-csv', [
                'cycle_id' => $cycle->id,
                'variant' => 'bank',
                'search' => '00300',
                'sort' => 'bank_account_number',
                'dir' => 'asc',
            ]))
            ->assertOk();

        $xlsxBytes = $exportResponse->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'pay_export_') . '.xlsx';
        file_put_contents($tmpFile, $xlsxBytes);
        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheetText = collect($spreadsheet->getActiveSheet()->toArray())
                ->flatten()
                ->filter()
                ->implode(' | ');
        } finally {
            @unlink($tmpFile);
        }

        $this->assertStringContainsString('100200300', $sheetText);
        $this->assertStringContainsString('200300400', $sheetText);
        $this->assertStringNotContainsString('airtm_alpha', $sheetText);
        $this->assertStringNotContainsString($pEmpty->user->email, $sheetText);
    }
}
