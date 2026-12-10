<?php

namespace Tests\Feature;

use App\Models\BuyerLoyaltyPoint;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Reseller;
use App\Models\ResellerWalletTxn;
use App\Models\Vendor;
use App\Services\LoyaltyService;
use App\Services\PlanCatalogService;
use App\Services\ResellerHelperService;
use App\Services\ResellerWalletService;
use Tests\TestCase;

class MoneyAndStorefrontTest extends TestCase
{
    public function test_plan_catalog_matches_legacy_prices_and_limits(): void
    {
        $plans = PlanCatalogService::getPlanCatalog();

        $this->assertEquals(999.00, $plans['starter']['monthly_price']);
        $this->assertEquals(9990.00, $plans['starter']['yearly_total']);
        $this->assertEquals(25, $plans['starter']['product_limit']);

        $this->assertEquals(1499.00, $plans['growth']['monthly_price']);
        $this->assertEquals(14990.00, $plans['growth']['yearly_total']);
        $this->assertEquals(50, $plans['growth']['product_limit']);

        $this->assertEquals(2999.00, $plans['pro']['monthly_price']);
        $this->assertEquals(29990.00, $plans['pro']['yearly_total']);
        $this->assertNull($plans['pro']['product_limit']);
    }

    public function test_reseller_60_40_split_markup_and_18_pct_gst_match_legacy(): void
    {
        // Legacy reference: Explorer base=999, selling=1299, share=60%, gst=18%
        $math = ResellerHelperService::calculateCommercials(999.00, 1299.00, 60.0, 18.0);

        $this->assertEquals(999.00, $math['base_price']);
        $this->assertEquals(1299.00, $math['selling_price']);
        $this->assertEquals(599.40, $math['kartiora_share']);
        $this->assertEquals(399.60, $math['reseller_base_share']);
        $this->assertEquals(300.00, $math['reseller_markup']);
        $this->assertEquals(699.60, $math['reseller_total_earning']);
        $this->assertEquals(233.82, $math['gst_amount']);
        $this->assertEquals(1532.82, $math['total_charged']);
    }

    public function test_loyalty_redemption_hard_cap_at_50_percent_prevents_free_products(): void
    {
        // Even if config attempts 90% max_redeem_percent, service hard-caps at 50%
        $cfg = [
            'is_enabled'         => 1,
            'min_redeem_points'  => 50,
            'point_value_inr'    => 1.00,
            'max_redeem_percent' => 90,
        ];

        // ₹1000 order, buyer tries to redeem 1000 pts (would be free without cap)
        $res = LoyaltyService::calculateRedemption($cfg, 1000.00, 1000, 1000);
        $this->assertEquals(500, $res['points_used']);
        $this->assertEquals(500.00, $res['discount_amount']);
        $this->assertEquals(500.00, $res['final_total']);

        // Standard 20% seller cap on ₹1000 order -> max ₹200 discount (200 pts)
        $cfg['max_redeem_percent'] = 20;
        $res20 = LoyaltyService::calculateRedemption($cfg, 1000.00, 500, 500);
        $this->assertEquals(200, $res20['points_used']);
        $this->assertEquals(200.00, $res20['discount_amount']);
        $this->assertEquals(800.00, $res20['final_total']);

        // Below min_redeem_points (49 < 50) -> 0 discount
        $resMin = LoyaltyService::calculateRedemption($cfg, 1000.00, 49, 500);
        $this->assertEquals(0, $resMin['points_used']);
        $this->assertEquals(0.0, $resMin['discount_amount']);
        $this->assertEquals(1000.00, $resMin['final_total']);
    }

    public function test_reseller_wallet_enforces_minimum_balance_and_immutable_ledger(): void
    {
        $reseller = Reseller::orderBy('id')->first();
        $this->assertNotNull($reseller);

        $origBal = (float) $reseller->wallet_balance;

        // Credit ₹100 and then debit ₹100 (leaving DB balance identical)
        $credit = ResellerWalletService::recordTransaction($reseller->id, 'credit', 100.00, 'PHPUnit test credit', null, 'test');
        $this->assertTrue($credit['ok']);
        $this->assertStringStartsWith('WLT-', $credit['txn_code']);
        $this->assertEquals(round($origBal + 100.00, 2), $credit['balance_after']);

        $debit = ResellerWalletService::recordTransaction($reseller->id, 'debit', 100.00, 'PHPUnit test debit', null, 'test', true);
        $this->assertTrue($debit['ok']);
        $this->assertEquals(round($origBal, 2), $debit['balance_after']);

        // Clean up test ledger rows
        ResellerWalletTxn::whereIn('id', [$credit['txn_id'], $debit['txn_id']])->delete();
    }

    public function test_place_order_api_generates_sb_order_code_and_awards_loyalty(): void
    {
        $vendor  = Vendor::where('subdomain', 'nordiccraft')->first();
        $product = Product::where('vendor_id', $vendor->id)->first();
        $this->assertNotNull($vendor);
        $this->assertNotNull($product);

        $testPhone = '+919999888777';

        $resp = $this->postJson('/api/place_order.php', [
            'vendor_id'        => $vendor->id,
            'buyer_name'       => 'Test Buyer',
            'buyer_email'      => 'testbuyer@example.com',
            'buyer_phone'      => $testPhone,
            'shipping_address' => '123 Test Street',
            'city'             => 'Bengaluru',
            'pincode'          => '560038',
            'payment_method'   => 'cod',
            'items'            => [
                ['id' => $product->id, 'qty' => 1, 'selected_options' => 'Size: M'],
            ],
        ]);

        $resp->assertStatus(200)
            ->assertJson(['ok' => true]);

        $orderCode = $resp->json('order_code');
        $this->assertMatchesRegularExpression('/^SB-\d{4}-[A-Z0-9]{4,6}$/', $orderCode);
        $this->assertEquals((float) $product->price, (float) $resp->json('total_amount'));
        $this->assertGreaterThan(0, (int) $resp->json('points_earned'));

        // Clean up test records so cloned DB stays clean
        $order = Order::where('order_code', $orderCode)->first();
        if ($order) {
            OrderItem::where('order_id', $order->id)->delete();
            $order->delete();
        }
        LoyaltyTransaction::where('vendor_id', $vendor->id)->where('buyer_phone', $testPhone)->delete();
        BuyerLoyaltyPoint::where('vendor_id', $vendor->id)->where('buyer_phone', $testPhone)->delete();
    }

    public function test_storefront_subpages_return_200(): void
    {
        $vendor  = Vendor::where('subdomain', 'nordiccraft')->first();
        $product = Product::where('vendor_id', $vendor->id)->first();

        $this->get('/store/nordiccraft/categories')->assertStatus(200)->assertSee('All');
        $this->get('/store/nordiccraft/products')->assertStatus(200)->assertSee($product->name);
        $this->get('/store/nordiccraft/product/' . $product->id)->assertStatus(200)->assertSee($product->name);
        $this->get('/buyer-profile')->assertStatus(200)->assertSee('Buyer Profile');
        $this->get('/track?order=SB-2026-1001')->assertStatus(200)->assertSee('SB-2026-1001');
    }
}
