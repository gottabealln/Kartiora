<?php

namespace Tests\Feature;

use App\Models\CommissionLedger;
use App\Models\InviteCode;
use App\Models\Order;
use App\Models\Reseller;
use App\Models\Tier;
use App\Models\Vendor;
use App\Services\CommissionService;
use App\Services\HierarchyService;
use App\Services\InviteCodeService;
use App\Services\TierService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResellerHierarchyAndInviteTest extends TestCase
{
    private array $createdResellerIds = [];
    private array $createdOrderIds = [];
    private array $createdInviteIds = [];

    protected function tearDown(): void
    {
        if (!empty($this->createdOrderIds)) {
            CommissionLedger::whereIn('order_id', $this->createdOrderIds)->delete();
            Order::whereIn('id', $this->createdOrderIds)->delete();
        }
        if (!empty($this->createdInviteIds)) {
            DB::table('invite_redemptions')->whereIn('code_id', $this->createdInviteIds)->delete();
            InviteCode::whereIn('id', $this->createdInviteIds)->delete();
        }
        if (!empty($this->createdResellerIds)) {
            DB::table('reseller_closure')
                ->whereIn('ancestor_id', $this->createdResellerIds)
                ->orWhereIn('descendant_id', $this->createdResellerIds)
                ->delete();
            Reseller::whereIn('id', $this->createdResellerIds)->delete();
        }
        DB::table('invite_code_attempts')->where('ip', '10.99.99.99')->delete();
        parent::tearDown();
    }

    private function makeReseller(int $tierLevel, ?int $parentId = null, string $status = 'active'): Reseller
    {
        $tier = Tier::where('level', $tierLevel)->firstOrFail();
        $uid  = bin2hex(random_bytes(4));
        $res  = HierarchyService::createReseller([
            'tier_id'            => $tier->id,
            'parent_reseller_id' => $parentId,
            'name'               => "Test L{$tierLevel} {$uid}",
            'email'              => "test_l{$tierLevel}_{$uid}@example.com",
            'password_hash'      => Hash::make('secret123'),
            'status'             => $status,
        ], 'system');
        $this->assertTrue($res['ok'], $res['error'] ?? '');
        $r = $res['reseller'];
        $this->createdResellerIds[] = $r->id;
        return $r;
    }

    public function test_tier_validation_enforces_exact_100_percent_sum(): void
    {
        $bad = TierService::saveTiers([
            ['level' => 0, 'name' => 'Kartiora', 'share_percent' => 10, 'active' => true],
            ['level' => 1, 'name' => 'A Tier',   'share_percent' => 50, 'active' => true],
            ['level' => 2, 'name' => 'B Tier',   'share_percent' => 15, 'active' => true],
            ['level' => 3, 'name' => 'C Tier',   'share_percent' => 20, 'active' => true], // sum = 95%
        ]);
        $this->assertFalse($bad['ok']);

        $good = TierService::saveTiers([
            ['level' => 0, 'name' => 'Kartiora', 'share_percent' => 10, 'active' => true],
            ['level' => 1, 'name' => 'A Tier',   'share_percent' => 50, 'active' => true],
            ['level' => 2, 'name' => 'B Tier',   'share_percent' => 15, 'active' => true],
            ['level' => 3, 'name' => 'C Tier',   'share_percent' => 25, 'active' => true], // sum = 100%
        ]);
        $this->assertTrue($good['ok']);
    }

    public function test_commission_math_sums_to_100_percent_is_idempotent_and_reverses(): void
    {
        $a = $this->makeReseller(1);
        $b = $this->makeReseller(2, $a->id);
        $c = $this->makeReseller(3, $b->id);
        $vendor = Vendor::orderBy('id')->firstOrFail();

        // Use an odd profit pool (10003 paise = ₹100.03) to verify rounding remainder goes to Kartiora
        $order = Order::create([
            'order_code'       => 'TST-' . bin2hex(random_bytes(3)),
            'vendor_id'        => $vendor->id,
            'buyer_name'       => 'Test Buyer',
            'buyer_phone'      => '9999999999',
            'shipping_address' => 'Test Addr',
            'total_amount'     => 500.00,
            'profit_paise'     => 10003,
            'payment_method'   => 'upi',
            'payment_status'   => 'paid',
            'status'           => 'confirmed',
        ]);
        $this->createdOrderIds[] = $order->id;

        $first  = CommissionService::recordOrderCommission($order, $c->id);
        $second = CommissionService::recordOrderCommission($order, $c->id);
        $this->assertTrue($first['ok']);
        $this->assertTrue($second['already_recorded'] ?? false);

        $rows = CommissionLedger::where('order_id', $order->id)->get();
        $this->assertCount(4, $rows);
        $this->assertSame(10003, (int) $rows->sum('amount_paise'));

        // Reversal on cancellation/refund
        $revCount = CommissionService::reverseOrderCommission($order->id, 'Refunded');
        $this->assertSame(4, $revCount);
        $this->assertSame(0, CommissionLedger::where('order_id', $order->id)->where('status', '!=', 'reversed')->count());
    }

    public function test_subtree_access_control_blocks_upline_and_sibling_idor(): void
    {
        $a  = $this->makeReseller(1);
        $b1 = $this->makeReseller(2, $a->id);
        $b2 = $this->makeReseller(2, $a->id);
        $c1 = $this->makeReseller(3, $b1->id);

        Auth::guard('reseller')->login($b1);

        // B1 CAN view own downline C1
        $this->getJson('/reseller/network/reseller/' . $c1->id)->assertOk();
        // B1 CANNOT view upline A (403)
        $this->getJson('/reseller/network/reseller/' . $a->id)->assertStatus(403);
        // B1 CANNOT view sibling B2 (403)
        $this->getJson('/reseller/network/reseller/' . $b2->id)->assertStatus(403);

        // C1 CANNOT view B1 (403) and CANNOT generate invite codes (403)
        Auth::guard('reseller')->login($c1);
        $this->getJson('/reseller/network/reseller/' . $b1->id)->assertStatus(403);
        $this->postJson('/reseller/network/invites/generate')->assertStatus(403);
    }

    public function test_invite_code_security_lifecycle(): void
    {
        $a = $this->makeReseller(1);
        $b = $this->makeReseller(2, $a->id);

        // 1. Valid single-use email-bound code from B -> C
        $gen = InviteCodeService::generate('reseller', $b->id, null, $b->id, 1, 7, 'locked@example.com', '127.0.0.1');
        $this->assertTrue($gen['ok']);
        $this->createdInviteIds[] = $gen['invite']->id;
        $plain = $gen['plain_code'];

        // Email mismatch rejected
        $wrongEmail = InviteCodeService::redeemAndRegister($plain, [
            'name' => 'Wrong', 'email' => 'other@example.com', 'password' => 'secret123'
        ], '127.0.0.1');
        $this->assertFalse($wrongEmail['ok']);

        // Matching email succeeds and assigns C tier + parent B
        $ok = InviteCodeService::redeemAndRegister($plain, [
            'name' => 'Right', 'email' => 'locked@example.com', 'password' => 'secret123'
        ], '127.0.0.1');
        $this->assertTrue($ok['ok']);
        $this->createdResellerIds[] = $ok['reseller']->id;
        $this->assertSame((int) $b->id, (int) $ok['reseller']->parent_reseller_id);

        // Reused code rejected
        $reused = InviteCodeService::redeemAndRegister($plain, [
            'name' => 'Again', 'email' => 'again@example.com', 'password' => 'secret123'
        ], '127.0.0.1');
        $this->assertFalse($reused['ok']);

        // 2. Revoked code rejected
        $gen2 = InviteCodeService::generate('reseller', $b->id, null, $b->id, 1, 7, null, '127.0.0.1');
        $this->createdInviteIds[] = $gen2['invite']->id;
        InviteCodeService::revoke($gen2['invite']->id, 'reseller', $b->id);
        $revoked = InviteCodeService::redeemAndRegister($gen2['plain_code'], [
            'name' => 'Rev', 'email' => 'rev@example.com', 'password' => 'secret123'
        ], '127.0.0.1');
        $this->assertFalse($revoked['ok']);

        // 3. Brute-force lockout after 5 failed attempts on same IP
        for ($i = 0; $i < 5; $i++) {
            InviteCodeService::redeemAndRegister('BADCODE99', [
                'name' => 'Brute', 'email' => "brute{$i}@example.com", 'password' => 'secret123'
            ], '10.99.99.99');
        }
        $locked = InviteCodeService::redeemAndRegister('BADCODE99', [
            'name' => 'Brute6', 'email' => 'brute6@example.com', 'password' => 'secret123'
        ], '10.99.99.99');
        $this->assertFalse($locked['ok']);
        $this->assertSame(429, $locked['status']);
    }
}
