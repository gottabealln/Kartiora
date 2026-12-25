<?php

namespace Database\Seeders;

use App\Models\Reseller;
use App\Models\ResellerCustomer;
use App\Models\Tier;
use App\Models\Vendor;
use App\Services\HierarchyService;
use App\Services\PartnerTargetService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds a realistic District Channel Partner (B-Tier / KCP) showcase account
 * with KYC completed, 5 C-Tier (KBA) Business Associates, active targets,
 * storekeeper invite codes, and 14 days of credited storekeeper sales.
 *
 * Run: php artisan db:seed --class=PartnerShowcaseSeeder
 */
class PartnerShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $tierA = Tier::where('level', 1)->firstOrFail();
        $tierB = Tier::where('level', 2)->firstOrFail();
        $tierC = Tier::where('level', 3)->firstOrFail();

        $pw = Hash::make('Partner@2026');

        // 1. Ensure an A-Tier parent exists
        $parentA = Reseller::where('tier_id', $tierA->id)->orderBy('id')->first();
        if (!$parentA) {
            $resA = HierarchyService::createReseller([
                'tier_id'       => $tierA->id,
                'name'          => 'South Region Master',
                'business_name' => 'Kartiora South Distribution',
                'email'         => 'master.south@kartiora.com',
                'phone'         => '+91 98470 00001',
                'password_hash' => $pw,
                'status'        => 'active',
            ], 'system');
            $parentA = $resA['reseller'];
        }

        // 2. Create or fetch the showcase B-Tier Channel Partner (KCP)
        $partnerEmail = 'partner.demo@kartiora.com';
        $partner = Reseller::where('email', $partnerEmail)->first();
        if (!$partner) {
            $resB = HierarchyService::createReseller([
                'tier_id'            => $tierB->id,
                'parent_reseller_id' => $parentA->id,
                'name'               => 'Arjun Menon',
                'business_name'      => 'Malabar Commerce Network',
                'email'              => $partnerEmail,
                'phone'              => '+91 98470 55101',
                'password_hash'      => $pw,
                'status'             => 'active',
            ], 'system');
            $partner = $resB['reseller'];
        } else {
            $partner->password_hash = $pw;
            $partner->status = 'active';
            $partner->tier_id = $tierB->id;
            if (!$partner->parent_reseller_id) {
                $partner->parent_reseller_id = $parentA->id;
            }
            $partner->save();
        }

        // Complete KYC fields so login goes directly to dashboard
        if (Schema::hasColumn('resellers', 'pan_number')) {
            DB::table('resellers')->where('id', $partner->id)->update([
                'pan_number'          => 'ABCDE1234F',
                'id_proof_type'       => 'aadhaar',
                'id_proof_number'     => '4829 6102 7734',
                'passport_photo_path' => '/assets/images/kartiora-logo.png',
                'bank_account_holder' => 'Arjun Menon',
                'bank_name'           => 'HDFC Bank',
                'bank_account_number' => '50100482910442',
                'bank_ifsc'           => 'HDFC0001234',
            ]);
        }

        // 3. Assign monthly target from A-Tier to this KCP partner (100 sales / ₹2,00,000)
        PartnerTargetService::setTarget(
            $partner->id,
            'reseller',
            $parentA->id,
            100,
            200000,
            'monthly',
            null,
            null,
            'District monthly onboarding target — Ernakulam'
        );

        // 4. Create 5 C-Tier (KBA) Business Associates under this partner
        $kbaProfiles = [
            ['name' => 'Sneha Nair',    'biz' => 'Kochi Retail Growth',  'email' => 'kba1.demo@kartiora.com', 'sales_t' => 15, 'rev_t' => 30000],
            ['name' => 'Rahul Krishnan','biz' => 'Edappally Biz Hub',    'email' => 'kba2.demo@kartiora.com', 'sales_t' => 15, 'rev_t' => 30000],
            ['name' => 'Meera Joseph',  'biz' => 'Aluva Merchant Desk',  'email' => 'kba3.demo@kartiora.com', 'sales_t' => 15, 'rev_t' => 30000],
            ['name' => 'Faisal Rahman', 'biz' => 'Kakkanad SMB Sales',   'email' => 'kba4.demo@kartiora.com', 'sales_t' => 15, 'rev_t' => 30000],
            ['name' => 'Divya Varma',   'biz' => 'Fort Kochi Digital',   'email' => 'kba5.demo@kartiora.com', 'sales_t' => 15, 'rev_t' => 30000],
        ];

        $kbas = [];
        foreach ($kbaProfiles as $idx => $kp) {
            $kba = Reseller::where('email', $kp['email'])->first();
            if (!$kba) {
                $resC = HierarchyService::createReseller([
                    'tier_id'            => $tierC->id,
                    'parent_reseller_id' => $partner->id,
                    'name'               => $kp['name'],
                    'business_name'      => $kp['biz'],
                    'email'              => $kp['email'],
                    'phone'              => '+91 98471 0000' . ($idx + 1),
                    'password_hash'      => $pw,
                    'status'             => 'active',
                ], 'system');
                $kba = $resC['reseller'];
            }
            if (Schema::hasColumn('resellers', 'pan_number')) {
                DB::table('resellers')->where('id', $kba->id)->update([
                    'pan_number'          => 'KBAPL' . (1000 + $idx) . 'A',
                    'id_proof_type'       => 'aadhaar',
                    'id_proof_number'     => '5510 2200 ' . (3300 + $idx),
                    'passport_photo_path' => '/assets/images/kartiora-logo.png',
                    'bank_account_holder' => $kp['name'],
                    'bank_name'           => 'SBI',
                    'bank_account_number' => '309112200' . (4400 + $idx),
                    'bank_ifsc'           => 'SBIN0004321',
                ]);
            }
            PartnerTargetService::setTarget(
                $kba->id,
                'reseller',
                $partner->id,
                $kp['sales_t'],
                $kp['rev_t'],
                'monthly',
                null,
                null,
                'Monthly associate quota'
            );
            $kbas[] = $kba;
        }

        // 5. Generate Storekeeper Invite Codes for the KCP partner & each KBA
        $partnerCodes = DB::table('seller_invite_codes')->where('reseller_id', $partner->id)->pluck('code')->all();
        if (count($partnerCodes) < 3) {
            foreach (['MG Road Retailers', 'Ernakulam Wholesale Drive', 'WhatsApp Outreach'] as $lbl) {
                $gen = PartnerTargetService::generateSellerInviteCode($partner, $lbl);
                $partnerCodes[] = $gen['code'];
            }
        }

        $kbaCodes = [];
        foreach ($kbas as $i => $kba) {
            $existingCode = DB::table('seller_invite_codes')->where('reseller_id', $kba->id)->value('code');
            if (!$existingCode) {
                $gen = PartnerTargetService::generateSellerInviteCode($kba, 'Field Sales Code');
                $existingCode = $gen['code'];
            }
            $kbaCodes[$i] = $existingCode;
        }

        // 6. Seed 18 realistic storekeeper sales across the last 13 days (direct + KBA team rollup)
        $sampleStores = [
            ['name' => 'Spice Route Organics',   'slug' => 'spiceroute-org',   'plan' => 'ultimate',  'cycle' => 'yearly',  'price' => 29990, 'days_ago' => 12, 'owner' => 'partner', 'code_idx' => 0],
            ['name' => 'Vembanad Handlooms',     'slug' => 'vembanad-looms',   'plan' => 'essential', 'cycle' => 'yearly',  'price' => 14990, 'days_ago' => 11, 'owner' => 'kba',     'code_idx' => 0],
            ['name' => 'Malabar Roast Coffee',   'slug' => 'malabar-roast',    'plan' => 'essential', 'cycle' => 'monthly', 'price' => 1499,  'days_ago' => 10, 'owner' => 'kba',     'code_idx' => 0],
            ['name' => 'Kochi Home Crafts',      'slug' => 'kochi-crafts',     'plan' => 'explorer',  'cycle' => 'yearly',  'price' => 9990,  'days_ago' => 9,  'owner' => 'partner', 'code_idx' => 1],
            ['name' => 'Aroma Ayurvedic Herbs',  'slug' => 'aroma-ayurveda',   'plan' => 'ultimate',  'cycle' => 'monthly', 'price' => 2999,  'days_ago' => 8,  'owner' => 'kba',     'code_idx' => 1],
            ['name' => 'Luxe Saree Studio',      'slug' => 'luxe-saree-co',    'plan' => 'essential', 'cycle' => 'yearly',  'price' => 14990, 'days_ago' => 7,  'owner' => 'kba',     'code_idx' => 0],
            ['name' => 'Peak Fitness Gear',      'slug' => 'peak-fitness-in',  'plan' => 'explorer',  'cycle' => 'monthly', 'price' => 999,   'days_ago' => 6,  'owner' => 'kba',     'code_idx' => 2],
            ['name' => 'FreshCatch Seafoods',    'slug' => 'freshcatch-koc',   'plan' => 'essential', 'cycle' => 'monthly', 'price' => 1499,  'days_ago' => 6,  'owner' => 'partner', 'code_idx' => 0],
            ['name' => 'Aura Silver Jewels',     'slug' => 'aura-silver-in',   'plan' => 'ultimate',  'cycle' => 'yearly',  'price' => 29990, 'days_ago' => 5,  'owner' => 'kba',     'code_idx' => 1],
            ['name' => 'Urban Step Footwear',    'slug' => 'urban-step-koc',   'plan' => 'essential', 'cycle' => 'monthly', 'price' => 1499,  'days_ago' => 4,  'owner' => 'kba',     'code_idx' => 3],
            ['name' => 'GreenLeaf Nursery',      'slug' => 'greenleaf-nursery','plan' => 'explorer',  'cycle' => 'monthly', 'price' => 999,   'days_ago' => 4,  'owner' => 'partner', 'code_idx' => 2],
            ['name' => 'Velvet Bakehouse',       'slug' => 'velvet-bakehouse', 'plan' => 'essential', 'cycle' => 'yearly',  'price' => 14990, 'days_ago' => 3,  'owner' => 'kba',     'code_idx' => 0],
            ['name' => 'Nova Tech Accessories',  'slug' => 'nova-tech-acc',    'plan' => 'ultimate',  'cycle' => 'monthly', 'price' => 2999,  'days_ago' => 2,  'owner' => 'kba',     'code_idx' => 2],
            ['name' => 'Coastal Linen Wear',     'slug' => 'coastal-linen',    'plan' => 'essential', 'cycle' => 'monthly', 'price' => 1499,  'days_ago' => 2,  'owner' => 'partner', 'code_idx' => 1],
            ['name' => 'Kera Pure Coconut Oils', 'slug' => 'kera-pure-oils',   'plan' => 'explorer',  'cycle' => 'yearly',  'price' => 9990,  'days_ago' => 1,  'owner' => 'kba',     'code_idx' => 4],
            ['name' => 'Artisan Brass Decor',    'slug' => 'artisan-brass',    'plan' => 'ultimate',  'cycle' => 'monthly', 'price' => 2999,  'days_ago' => 1,  'owner' => 'kba',     'code_idx' => 1],
            ['name' => 'Deccan Leather Works',   'slug' => 'deccan-leather',   'plan' => 'essential', 'cycle' => 'monthly', 'price' => 1499,  'days_ago' => 0,  'owner' => 'partner', 'code_idx' => 0],
            ['name' => 'Bloom Kids Boutique',    'slug' => 'bloom-kids-store', 'plan' => 'essential', 'cycle' => 'yearly',  'price' => 14990, 'days_ago' => 0,  'owner' => 'kba',     'code_idx' => 0],
        ];

        $vendorTierMap = [
            'explorer'  => 'starter',
            'essential' => 'growth',
            'ultimate'  => 'pro',
        ];
        $sellerPw = Hash::make('Seller@2026');
        foreach ($sampleStores as $st) {
            $email = $st['slug'] . '@demo-store.kartiora.in';
            $vendor = Vendor::where('subdomain', $st['slug'])->first();
            if (!$vendor) {
                $vendor = Vendor::create([
                    'subdomain'     => $st['slug'],
                    'name'          => $st['name'],
                    'logo_initials' => strtoupper(substr($st['name'], 0, 2)),
                    'business_type' => 'Retail Store',
                    'owner_name'    => $st['name'] . ' Owner',
                    'owner_email'   => $email,
                    'contact_email' => $email,
                    'password_hash' => $sellerPw,
                    'phone'         => '+91 98472 10000',
                    'plan_tier'     => $vendorTierMap[$st['plan']] ?? 'starter',
                    'billing_cycle' => $st['cycle'],
                    'plan_price'    => $st['price'],
                    'status'        => 'active',
                    'ui_theme'      => 'editorial',
                ]);
            }

            $code = $st['owner'] === 'partner'
                ? $partnerCodes[$st['code_idx']]
                : $kbaCodes[$st['code_idx']];

            $sale = PartnerTargetService::recordSellerSale($vendor, $code, (float) $st['price']);
            if ($sale) {
                $ts = now()->subDays($st['days_ago'])->setTime(11, 30);
                DB::table('partner_sales')->where('id', $sale->id)->update([
                    'credited_at' => $ts,
                    'created_at'  => $ts,
                ]);
            }

            // Also seed into reseller_customers for the KCP partner so "My Customers" & Overview show live stats
            if ($st['owner'] === 'partner' && !ResellerCustomer::where('reseller_id', $partner->id)->where('email', $email)->exists()) {
                $sell   = (float) $st['price'];
                $kShare = round($sell * 0.60, 2);
                $rShare = round($sell * 0.15, 2);
                $gst    = round($sell * 0.18, 2);
                ResellerCustomer::create([
                    'reseller_id'            => $partner->id,
                    'customer_name'          => $st['name'] . ' Owner',
                    'business_name'          => $st['name'],
                    'email'                  => $email,
                    'phone'                  => '+91 98472 10000',
                    'domain_name'            => $st['slug'] . '.kartiora.com',
                    'plan_key'               => $st['plan'],
                    'billing_cycle'          => $st['cycle'],
                    'base_price'             => $sell,
                    'selling_price'          => $sell,
                    'kartiora_share'         => $kShare,
                    'reseller_base_share'    => $rShare,
                    'reseller_markup'        => 0,
                    'reseller_total_earning' => $rShare,
                    'gst_amount'             => $gst,
                    'total_charged'          => round($sell + $gst, 2),
                    'status'                 => 'active',
                    'starts_at'              => now()->subDays($st['days_ago']),
                    'expires_at'             => now()->addMonths($st['cycle'] === 'yearly' ? 12 : 1),
                ]);
            }
        }

        $this->command?->info("Showcase Channel Partner ready: {$partner->email} (Code: {$partner->reseller_code}, Password: Partner@2026)");
    }
}
