<?php

namespace Database\Seeders;

use App\Models\CommissionLedger;
use App\Models\Order;
use App\Models\Reseller;
use App\Models\ResellerPayout;
use App\Models\Tier;
use App\Models\Vendor;
use App\Services\CommissionService;
use App\Services\HierarchyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Separable testing seeder matching 1 A-tier -> 14 B-tier -> 25 C-tier per B-tier (365 nodes).
 * Run explicitly: php artisan db:seed --class=HierarchyDemoSeeder
 */
class HierarchyDemoSeeder extends Seeder
{
    public function run(): void
    {
        $tierA = Tier::where('level', 1)->firstOrFail();
        $tierB = Tier::where('level', 2)->firstOrFail();
        $tierC = Tier::where('level', 3)->firstOrFail();
        $pw    = Hash::make('demo1234');

        // 1 A-Tier Reseller
        $a = Reseller::where('email', 'demo-a1@kartiora-test.local')->first();
        if (!$a) {
            $res = HierarchyService::createReseller([
                'reseller_code' => 'A-01',
                'tier_id'       => $tierA->id,
                'name'          => 'Demo A-Tier Master',
                'business_name' => 'Apex Distribution (A-Tier)',
                'email'         => 'demo-a1@kartiora-test.local',
                'phone'         => '+91 90000 00001',
                'password_hash' => $pw,
                'status'        => 'active',
            ], 'system');
            $a = $res['reseller'];
        }

        // 14 B-Tier Channel Partners (KCP) under A-01, each with 25 C-Tier Business Associates (KBA)
        $kbaSeq = 1;
        for ($bIdx = 1; $bIdx <= 14; $bIdx++) {
            $bEmail = "demo-b{$bIdx}@kartiora-test.local";
            $b = Reseller::where('email', $bEmail)->first();
            if (!$b) {
                $bRes = HierarchyService::createReseller([
                    'reseller_code'      => 'KCP-' . str_pad((string) $bIdx, 2, '0', STR_PAD_LEFT),
                    'tier_id'            => $tierB->id,
                    'parent_reseller_id' => $a->id,
                    'name'               => "Demo B-Tier Partner {$bIdx}",
                    'business_name'      => "Region {$bIdx} Hub",
                    'email'              => $bEmail,
                    'phone'              => '+91 90001 ' . str_pad((string) $bIdx, 5, '0', STR_PAD_LEFT),
                    'password_hash'      => $pw,
                    'status'             => 'active',
                ], 'system');
                $b = $bRes['reseller'];
            }

            for ($cIdx = 1; $cIdx <= 25; $cIdx++) {
                $cEmail = "demo-b{$bIdx}-c{$cIdx}@kartiora-test.local";
                if (!Reseller::where('email', $cEmail)->exists()) {
                    HierarchyService::createReseller([
                        'reseller_code'      => 'KBA-' . str_pad((string) $kbaSeq, 2, '0', STR_PAD_LEFT),
                        'tier_id'            => $tierC->id,
                        'parent_reseller_id' => $b->id,
                        'name'               => "Demo C-Tier Associate {$bIdx}-{$cIdx}",
                        'business_name'      => "Storefront {$bIdx}-{$cIdx}",
                        'email'              => $cEmail,
                        'phone'              => '+91 90002 ' . str_pad((string) ($bIdx * 100 + $cIdx), 5, '0', STR_PAD_LEFT),
                        'password_hash'      => $pw,
                        'status'             => 'active',
                    ], 'system');
                }
                $kbaSeq++;
            }
        }

        // Seed sample paid orders, commission ledger splits (10/50/15/25), and payouts across B1..B14
        $vendor = Vendor::orderBy('id')->first();
        if ($vendor && CommissionLedger::count() < 20) {
            for ($bIdx = 1; $bIdx <= 14; $bIdx++) {
                foreach ([1, 2] as $cIdx) {
                    $cReseller = Reseller::where('email', "demo-b{$bIdx}-c{$cIdx}@kartiora-test.local")->first();
                    if (!$cReseller) continue;
                    $orderCode = 'HDB-' . str_pad((string) $bIdx, 2, '0', STR_PAD_LEFT) . '-C' . $cIdx;
                    if (Order::where('order_code', $orderCode)->exists()) continue;

                    $total  = 1500 + ($bIdx * 120) + ($cIdx * 80);
                    $profit = (int) round($total * 0.25 * 100); // 25% margin in paise
                    $ord = Order::create([
                        'order_code'       => $orderCode,
                        'vendor_id'        => $vendor->id,
                        'buyer_name'       => "Customer B{$bIdx}-{$cIdx}",
                        'buyer_email'      => "cust_b{$bIdx}_{$cIdx}@example.com",
                        'buyer_phone'      => '+91 98000 ' . str_pad((string) ($bIdx * 10 + $cIdx), 5, '0', STR_PAD_LEFT),
                        'shipping_address' => "Sector {$bIdx}, MG Road, Bengaluru",
                        'city'             => 'Bengaluru',
                        'pincode'          => '560038',
                        'payment_method'   => 'upi',
                        'payment_status'   => 'paid',
                        'payment_ref'      => 'PAY-' . $orderCode,
                        'total_amount'     => $total,
                        'profit_paise'     => $profit,
                        'status'           => 'delivered',
                    ]);
                    CommissionService::recordOrderCommission($ord, (int) $cReseller->id);
                }
            }

            // Record a sample payout to A-tier master
            if ($a && !ResellerPayout::where('reseller_id', $a->id)->exists()) {
                ResellerPayout::create([
                    'reseller_id'  => $a->id,
                    'amount_paise' => 250000, // ₹2,500.00
                    'reference'    => 'PO-DEMO-A1-001',
                    'status'       => 'paid',
                    'paid_by'      => 'Kartiora Finance',
                    'paid_at'      => now(),
                ]);
            }
        }
    }
}
