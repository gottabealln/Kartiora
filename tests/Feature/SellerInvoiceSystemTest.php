<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SellerInvoice;
use App\Models\Vendor;
use App\Services\SellerInvoiceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SellerInvoiceSystemTest extends TestCase
{
    private ?Vendor $sellerA = null;
    private ?Vendor $sellerB = null;
    private array $createdOrderIds = [];
    private array $createdInvoiceIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $vendors = Vendor::orderBy('id')->limit(2)->get();
        if ($vendors->count() < 2) {
            $this->markTestSkipped('At least 2 seeded vendors are required.');
        }
        $this->sellerA = $vendors[0];
        $this->sellerB = $vendors[1];
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdInvoiceIds)) {
            DB::table('seller_invoice_events')->whereIn('invoice_id', $this->createdInvoiceIds)->delete();
            DB::table('seller_invoice_items')->whereIn('invoice_id', $this->createdInvoiceIds)->delete();
            DB::table('seller_invoices')->whereIn('id', $this->createdInvoiceIds)->delete();
        }
        if (!empty($this->createdOrderIds)) {
            DB::table('orders')->whereIn('id', $this->createdOrderIds)->delete();
        }
        parent::tearDown();
    }

    private function makeOrder(Vendor $vendor, float $total = 1899.00, string $email = 'buyer@example.com'): Order
    {
        $order = Order::create([
            'vendor_id'      => $vendor->id,
            'order_code'     => 'TST-' . strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'buyer_name'     => 'Test Buyer',
            'buyer_email'    => $email,
            'buyer_phone'      => '9876543210',
            'shipping_address' => '12 MG Road, Kochi, Kerala 682001',
            'total_amount'     => $total,
            'payment_method' => 'UPI',
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);
        $this->createdOrderIds[] = $order->id;
        return $order;
    }

    public function test_sequential_numbering_idempotency_and_fy_reset(): void
    {
        $o1 = $this->makeOrder($this->sellerA, 1500.00);
        $o2 = $this->makeOrder($this->sellerA, 2500.00);
        $o3 = $this->makeOrder($this->sellerA, 3500.00);

        $inv1 = SellerInvoiceService::issueForOrder($o1, Carbon::create(2026, 5, 10));
        $inv1Dup = SellerInvoiceService::issueForOrder($o1, Carbon::create(2026, 5, 10));
        $inv2 = SellerInvoiceService::issueForOrder($o2, Carbon::create(2026, 6, 15));
        $invNextFy = SellerInvoiceService::issueForOrder($o3, Carbon::create(2027, 4, 2));

        $this->createdInvoiceIds = array_merge($this->createdInvoiceIds, [$inv1->id, $inv2->id, $invNextFy->id]);

        // Idempotency
        $this->assertSame($inv1->id, $inv1Dup->id);
        $this->assertSame($inv1->invoice_number, $inv1Dup->invoice_number);

        // Sequential & gap-free within FY 26-27
        $this->assertSame('26-27', $inv1->financial_year);
        $this->assertSame($inv1->sequence_number + 1, $inv2->sequence_number);

        // FY boundary reset on April 1, 2027 (FY 27-28)
        $this->assertSame('27-28', $invNextFy->financial_year);
        $this->assertSame(1, $invNextFy->sequence_number);

        // Exact paise total parity
        $this->assertSame(150000, $inv1->grand_total_paise);
        $this->assertSame('Rupees One Thousand Five Hundred Only', $inv1->snapshot_data['totals']['amount_in_words']);
    }

    public function test_branding_immutability_and_credit_notes(): void
    {
        $order = $this->makeOrder($this->sellerA, 4999.50);
        $inv = SellerInvoiceService::issueForOrder($order);
        $this->createdInvoiceIds[] = $inv->id;

        $origChecksum = $inv->pdf_checksum;
        $origSellerName = $inv->snapshot_data['seller']['business_name'];
        $this->assertNotEmpty($origChecksum);

        // Changing seller settings later must NOT alter issued invoice snapshot
        $settings = SellerInvoiceService::getSettings($this->sellerA);
        $prevName = $settings->business_name;
        $settings->update(['business_name' => 'Renamed Brand Later']);
        try {
            $reloaded = SellerInvoice::find($inv->id);
            $this->assertSame($origSellerName, $reloaded->snapshot_data['seller']['business_name']);
            $this->assertSame($origChecksum, $reloaded->pdf_checksum);
        } finally {
            $settings->update(['business_name' => $prevName]);
        }

        // Credit note for partial refund
        $cn = SellerInvoiceService::issueCreditNote($inv, 100000, 'Partial Refund');
        $this->createdInvoiceIds[] = $cn->id;
        $this->assertSame('credit_note', $cn->document_type);
        $this->assertStringStartsWith('CN/', $cn->invoice_number);
        $this->assertSame($inv->id, $cn->original_invoice_id);
        $this->assertSame(100000, $cn->grand_total_paise);
    }

    public function test_authorization_signed_urls_public_verify_and_admin_panel(): void
    {
        $order = $this->makeOrder($this->sellerA, 999.00, 'private.buyer@example.com');
        $inv = SellerInvoiceService::issueForOrder($order);
        $this->createdInvoiceIds[] = $inv->id;

        // Seller A can view list, detail, download PDF, and export CSV
        $this->actingAs($this->sellerA, 'seller')->get('/admin/invoices')->assertOk();
        $this->actingAs($this->sellerA, 'seller')->get('/admin/invoices/' . $inv->public_id)->assertOk();
        $pdfRes = $this->actingAs($this->sellerA, 'seller')->get('/admin/invoices/' . $inv->public_id . '/download');
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
        $this->actingAs($this->sellerA, 'seller')->get('/admin/invoices/export-csv')->assertOk();

        // Seller B cannot access Seller A's invoice (404 tenant isolation)
        $this->actingAs($this->sellerB, 'seller')->get('/admin/invoices/' . $inv->public_id)->assertStatus(404);
        $this->actingAs($this->sellerB, 'seller')->get('/admin/invoices/' . $inv->public_id . '/download')->assertStatus(404);

        // Guest signed URL works; tampered signature is rejected (403)
        $signed = URL::temporarySignedRoute('invoice.guest_download', now()->addMinutes(10), ['publicId' => $inv->public_id]);
        $this->get($signed)->assertOk();
        $this->get($signed . 'tampered')->assertStatus(403);

        // Public verify page shows minimal non-sensitive info only (no buyer email)
        $verifyRes = $this->get('/invoice/verify/' . $inv->public_id);
        $verifyRes->assertOk()
            ->assertSee($inv->invoice_number)
            ->assertDontSee('private.buyer@example.com');
    }
}
