<?php

namespace Tests\Feature;

use App\Models\AccountingJournalEntry;
use App\Models\AccountingPeriod;
use App\Models\AccountingUser;
use App\Models\Reseller;
use App\Models\Vendor;
use App\Services\AccountingLedgerService;
use App\Services\AccountingWorkflowService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountingModuleTest extends TestCase
{
    public function test_double_entry_balance_and_idempotency(): void
    {
        AccountingLedgerService::ensureDefaults();

        // Unbalanced entry must be rejected
        $bad = AccountingLedgerService::postEntry(
            now()->toDateString(),
            'test',
            1,
            'Unbalanced test',
            [
                ['account_code' => '1000', 'debit_paise' => 10000, 'credit_paise' => 0],
                ['account_code' => '4000', 'debit_paise' => 0, 'credit_paise' => 9000],
            ]
        );
        $this->assertFalse($bad['ok']);

        // Balanced entry with idempotency key must not duplicate
        $key = 'test-idem-' . uniqid();
        $first = AccountingLedgerService::postEntry(
            now()->toDateString(),
            'test',
            1,
            'Balanced test',
            [
                ['account_code' => '1000', 'debit_paise' => 10000, 'credit_paise' => 0],
                ['account_code' => '4000', 'debit_paise' => 0, 'credit_paise' => 10000],
            ],
            $key
        );
        $this->assertTrue($first['ok']);
        $this->assertFalse($first['duplicate']);

        $second = AccountingLedgerService::postEntry(
            now()->toDateString(),
            'test',
            1,
            'Balanced test duplicate',
            [
                ['account_code' => '1000', 'debit_paise' => 10000, 'credit_paise' => 0],
                ['account_code' => '4000', 'debit_paise' => 0, 'credit_paise' => 10000],
            ],
            $key
        );
        $this->assertTrue($second['ok']);
        $this->assertTrue($second['duplicate']);
        $this->assertEquals($first['entry']->id, $second['entry']->id);

        AccountingJournalEntry::where('id', $first['entry']->id)->delete();
    }

    public function test_period_locking_blocks_posting_in_closed_month(): void
    {
        AccountingLedgerService::ensureDefaults();
        $ym = '2020-01';
        AccountingPeriod::updateOrCreate(['period_ym' => $ym], ['status' => 'closed', 'closed_at' => now()]);

        $res = AccountingLedgerService::postEntry(
            '2020-01-15',
            'test',
            1,
            'Attempt in closed period',
            [
                ['account_code' => '1000', 'debit_paise' => 5000, 'credit_paise' => 0],
                ['account_code' => '4000', 'debit_paise' => 0, 'credit_paise' => 5000],
            ]
        );
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('closed', strtolower($res['error']));

        AccountingPeriod::where('period_ym', $ym)->delete();
    }

    public function test_maker_checker_enforced_on_adjustments(): void
    {
        AccountingLedgerService::ensureDefaults();
        $rs = Reseller::first();
        $this->assertNotNull($rs);

        $created = AccountingWorkflowService::createAdjustment(
            (int) $rs->id,
            'bonus',
            25000,
            'Test maker-checker bonus',
            'accounting_user',
            9991,
            'accountant'
        );
        $this->assertTrue($created['ok']);
        $adj = $created['adjustment'];

        // Same user trying to approve must be blocked
        $selfApprove = AccountingWorkflowService::approveAdjustment($adj->id, true, 'accounting_user', 9991, 'accounts_manager');
        $this->assertFalse($selfApprove['ok']);
        $this->assertStringContainsString('maker-checker', strtolower($selfApprove['error']));

        // Different manager can approve
        $mgrApprove = AccountingWorkflowService::approveAdjustment($adj->id, true, 'accounting_user', 9992, 'accounts_manager');
        $this->assertTrue($mgrApprove['ok']);
        $this->assertEquals('approved', $mgrApprove['adjustment']->status);

        // Cleanup
        if ($mgrApprove['adjustment']->journal_entry_id) {
            AccountingJournalEntry::where('id', $mgrApprove['adjustment']->journal_entry_id)->delete();
        }
        $adj->delete();
    }

    public function test_role_based_access_control_and_superadmin_isolation(): void
    {
        $auditor = AccountingUser::where('role', 'auditor')->first() ?? AccountingUser::create([
            'name'          => 'Test Auditor',
            'email'         => 'auditor.test.' . uniqid() . '@kartiora.com',
            'password_hash' => Hash::make('secret123'),
            'role'          => 'auditor',
            'status'        => 'active',
        ]);

        $accountant = AccountingUser::where('role', 'accountant')->first() ?? AccountingUser::create([
            'name'          => 'Test Accountant',
            'email'         => 'accountant.test.' . uniqid() . '@kartiora.com',
            'password_hash' => Hash::make('secret123'),
            'role'          => 'accountant',
            'status'        => 'active',
        ]);

        // Auditor can read dashboard (200) but is blocked (403) from writing expenses or closing periods
        $this->actingAs($auditor, 'accounting')->get('/accounting/dashboard')->assertStatus(200);
        $this->actingAs($auditor, 'accounting')->post('/accounting/expenses', ['category' => 'Test', 'vendor_name' => 'V', 'amount_inr' => 10])->assertStatus(403);
        $this->actingAs($auditor, 'accounting')->post('/accounting/periods/close', ['period_ym' => '2025-01'])->assertStatus(403);

        // Accountant is blocked (403) from manager-only period close
        $this->actingAs($accountant, 'accounting')->post('/accounting/periods/close', ['period_ym' => '2025-01'])->assertStatus(403);

        // Accounting staff CANNOT access Super Admin hierarchy/tier settings (redirected to superadmin login)
        $this->actingAs($accountant, 'accounting')->get('/superadmin/hierarchy')->assertRedirect('/superadmin/login');
    }

    public function test_gst_invoice_splits_cgst_sgst_vs_igst(): void
    {
        AccountingLedgerService::ensureDefaults();
        $vendor = Vendor::first();
        $this->assertNotNull($vendor);

        // Intra-state (KL -> KL) => CGST + SGST, IGST = 0
        $intra = AccountingWorkflowService::createClientInvoice(
            (int) $vendor->id, 'invoice', now()->toDateString(), now()->addDays(15)->toDateString(), 'KL',
            [['description' => 'Test Intra', 'hsn_sac' => '998314', 'quantity' => 1, 'unit_price_paise' => 100000, 'gst_rate_bps' => 1800]],
            null, false, null, 'system', 0, 'superadmin'
        );
        $this->assertTrue($intra['ok']);
        $this->assertEquals(9000, $intra['invoice']->cgst_paise);
        $this->assertEquals(9000, $intra['invoice']->sgst_paise);
        $this->assertEquals(0, $intra['invoice']->igst_paise);

        // Inter-state (KL -> MH) => IGST = 18000, CGST = 0, SGST = 0
        $inter = AccountingWorkflowService::createClientInvoice(
            (int) $vendor->id, 'invoice', now()->toDateString(), now()->addDays(15)->toDateString(), 'MH',
            [['description' => 'Test Inter', 'hsn_sac' => '998314', 'quantity' => 1, 'unit_price_paise' => 100000, 'gst_rate_bps' => 1800]],
            null, false, null, 'system', 0, 'superadmin'
        );
        $this->assertTrue($inter['ok']);
        $this->assertEquals(0, $inter['invoice']->cgst_paise);
        $this->assertEquals(0, $inter['invoice']->sgst_paise);
        $this->assertEquals(18000, $inter['invoice']->igst_paise);

        // Cleanup
        foreach ([$intra['invoice'], $inter['invoice']] as $inv) {
            if ($inv->journal_entry_id) AccountingJournalEntry::where('id', $inv->journal_entry_id)->delete();
            $inv->delete();
        }
    }
}
