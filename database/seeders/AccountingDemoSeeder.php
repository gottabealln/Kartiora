<?php

namespace Database\Seeders;

use App\Models\AccountingInvoice;
use App\Models\AccountingUser;
use App\Models\Vendor;
use App\Services\AccountingLedgerService;
use App\Services\AccountingWorkflowService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AccountingDemoSeeder extends Seeder
{
    public function run(): void
    {
        AccountingLedgerService::ensureDefaults();

        // 1. Seed 3 role-based Accounting Staff accounts (password: accounting123)
        $staff = [
            ['name' => 'Priya Menon (Accountant)',       'email' => 'accountant@kartiora.com', 'role' => 'accountant'],
            ['name' => 'Rajesh Nair (Accounts Manager)', 'email' => 'manager@kartiora.com',    'role' => 'accounts_manager'],
            ['name' => 'Sneha Rao (Auditor)',            'email' => 'auditor@kartiora.com',    'role' => 'auditor'],
        ];
        foreach ($staff as $s) {
            AccountingUser::firstOrCreate(
                ['email' => $s['email']],
                [
                    'name'          => $s['name'],
                    'password_hash' => Hash::make('accounting123'),
                    'role'          => $s['role'],
                    'status'        => 'active',
                ]
            );
        }

        // 2. Seed demo client invoices + payments if none exist
        if (AccountingInvoice::count() === 0) {
            $vendors = Vendor::orderBy('id')->limit(3)->get();
            foreach ($vendors as $idx => $v) {
                $state = $idx === 1 ? 'MH' : 'KL'; // Demonstrate both CGST+SGST (KL) and IGST (MH)
                $res = AccountingWorkflowService::createClientInvoice(
                    (int) $v->id,
                    'invoice',
                    now()->subDays(20 - ($idx * 5))->toDateString(),
                    now()->subDays(5 - ($idx * 5))->toDateString(),
                    $state,
                    [[
                        'description'      => 'Kartiora Essential Storefront Subscription (Demo)',
                        'hsn_sac'          => '998314',
                        'quantity'         => 1,
                        'unit_price_paise' => 149900 + ($idx * 50000),
                        'gst_rate_bps'     => 1800,
                    ]],
                    'Demo seeded invoice',
                    true,
                    'monthly',
                    'system',
                    0,
                    'superadmin',
                    '127.0.0.1'
                );

                if ($res['ok'] && $idx === 0) {
                    AccountingWorkflowService::recordClientPayment(
                        (int) $res['invoice']->id,
                        (int) $res['invoice']->total_paise,
                        'UPI',
                        'UTR-DEMO-10001',
                        now()->subDays(2)->toDateString(),
                        'Demo full payment',
                        'system',
                        0,
                        'superadmin',
                        '127.0.0.1'
                    );
                }
            }

            // 3. Seed a demo operating expense
            AccountingWorkflowService::recordExpense(
                'Cloud Infrastructure',
                'Render Cloud Services (Demo)',
                450000, // ₹4,500.00
                now()->subDays(3)->toDateString(),
                null,
                'Monthly server hosting (Demo)',
                'system',
                0,
                'superadmin',
                '127.0.0.1'
            );

            // 4. Seed a demo reconciliation CSV import (1 matched + 1 unmatched)
            $csv = "date,reference,amount_inr\n"
                . now()->subDays(2)->toDateString() . ",UTR-DEMO-10001,1768.82\n"
                . now()->subDay()->toDateString() . ",UTR-UNMATCHED-999,2500.00\n";
            AccountingWorkflowService::importReconciliationCsv($csv, 'system', 0, 'superadmin', '127.0.0.1');
        }
    }
}
