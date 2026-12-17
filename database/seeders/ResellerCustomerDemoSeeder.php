<?php

namespace Database\Seeders;

use App\Models\Reseller;
use App\Models\ResellerCustomer;
use Illuminate\Database\Seeder;

class ResellerCustomerDemoSeeder extends Seeder
{
    public function run(): void
    {
        $demoTemplates = [
            [
                'customer_name' => 'Ananya Iyer',
                'business_name' => 'Malabar Spice & Crafts',
                'email_prefix'  => 'ananya',
                'phone'         => '+91 98470 11223',
                'domain_prefix' => 'malabarspice',
                'plan_key'      => 'essential',
                'billing_cycle' => 'monthly',
                'base_price'    => 1499.00,
                'selling_price' => 1799.00,
                'status'        => 'active',
                'days_offset'   => 24,
            ],
            [
                'customer_name' => 'Vikram Nair',
                'business_name' => 'Kochi Artisans Collective',
                'email_prefix'  => 'vikram',
                'phone'         => '+91 98471 44556',
                'domain_prefix' => 'kochiartisans',
                'plan_key'      => 'ultimate',
                'billing_cycle' => 'yearly',
                'base_price'    => 2999.00,
                'selling_price' => 3499.00,
                'status'        => 'active',
                'days_offset'   => 180,
            ],
            [
                'customer_name' => 'Meera Menon',
                'business_name' => 'Aura Botanicals Studio',
                'email_prefix'  => 'meera',
                'phone'         => '+91 98472 77889',
                'domain_prefix' => 'aurabotanicals',
                'plan_key'      => 'explorer',
                'billing_cycle' => 'monthly',
                'base_price'    => 999.00,
                'selling_price' => 1199.00,
                'status'        => 'active',
                'days_offset'   => 19,
            ],
            [
                'customer_name' => 'Siddharth Varma',
                'business_name' => 'Studio Clay & Linen',
                'email_prefix'  => 'siddharth',
                'phone'         => '+91 98473 33445',
                'domain_prefix' => 'studioclay',
                'plan_key'      => 'essential',
                'billing_cycle' => 'monthly',
                'base_price'    => 1499.00,
                'selling_price' => 1699.00,
                'status'        => 'active',
                'days_offset'   => 12,
            ],
            [
                'customer_name' => 'Divya Krishnan',
                'business_name' => 'Velvet Bean Roasters',
                'email_prefix'  => 'divya',
                'phone'         => '+91 98474 99001',
                'domain_prefix' => 'velvetbean',
                'plan_key'      => 'ultimate',
                'billing_cycle' => 'monthly',
                'base_price'    => 2999.00,
                'selling_price' => 3299.00,
                'status'        => 'active',
                'days_offset'   => 28,
            ],
            [
                'customer_name' => 'Arjun Das',
                'business_name' => 'Coastal Looms',
                'email_prefix'  => 'arjun',
                'phone'         => '+91 98475 66778',
                'domain_prefix' => 'coastallooms',
                'plan_key'      => 'explorer',
                'billing_cycle' => 'monthly',
                'base_price'    => 999.00,
                'selling_price' => 999.00,
                'status'        => 'trial',
                'days_offset'   => 11,
            ],
        ];

        // Seed for the top 15 active resellers (including any newly created ones with 0 customers)
        $resellers = Reseller::where('status', 'active')->orderByDesc('id')->limit(15)->get();

        foreach ($resellers as $rs) {
            if (ResellerCustomer::where('reseller_id', $rs->id)->count() > 0) {
                continue;
            }

            $sharePct = (float) ($rs->kartiora_share_pct ?: 60);
            foreach ($demoTemplates as $tpl) {
                $base    = $tpl['base_price'];
                $sell    = $tpl['selling_price'];
                $kShare  = round($base * ($sharePct / 100), 2);
                $rBase   = round($base - $kShare, 2);
                $rMarkup = max(0, round($sell - $base, 2));
                $rTotal  = round($rBase + $rMarkup, 2);
                $gst     = round($sell * 0.18, 2);

                ResellerCustomer::create([
                    'reseller_id'            => $rs->id,
                    'customer_name'          => $tpl['customer_name'],
                    'business_name'          => $tpl['business_name'],
                    'email'                  => $tpl['email_prefix'] . '.r' . $rs->id . '@kartiora-demo.in',
                    'phone'                  => $tpl['phone'],
                    'domain_name'            => $tpl['domain_prefix'] . $rs->id . '.kartiora.in',
                    'plan_key'               => $tpl['plan_key'],
                    'billing_cycle'          => $tpl['billing_cycle'],
                    'base_price'             => $base,
                    'selling_price'          => $sell,
                    'kartiora_share'         => $kShare,
                    'reseller_base_share'    => $rBase,
                    'reseller_markup'        => $rMarkup,
                    'reseller_total_earning' => $rTotal,
                    'gst_amount'             => $gst,
                    'total_charged'          => round($sell + $gst, 2),
                    'status'                 => $tpl['status'],
                    'starts_at'              => now()->subDays(10),
                    'expires_at'             => now()->addDays($tpl['days_offset']),
                ]);
            }
        }
    }
}
