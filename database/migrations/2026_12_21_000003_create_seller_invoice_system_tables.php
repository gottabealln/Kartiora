<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seller_invoice_settings')) {
            Schema::create('seller_invoice_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->unique();
                $table->string('prefix', 10)->default('INV');
                $table->boolean('gst_registered')->default(false);
                $table->string('gstin', 32)->nullable();
                $table->string('pan', 20)->nullable();
                $table->string('state_code', 10)->default('32');
                $table->string('state_name', 80)->default('Kerala');
                $table->string('business_name', 190)->nullable();
                $table->text('business_address')->nullable();
                $table->string('business_phone', 40)->nullable();
                $table->string('business_email', 190)->nullable();
                $table->string('business_website', 190)->nullable();
                $table->string('logo_path', 255)->nullable();
                $table->string('signature_path', 255)->nullable();
                $table->boolean('show_bank_details')->default(false);
                $table->string('bank_name', 120)->nullable();
                $table->string('bank_account_no', 60)->nullable();
                $table->string('bank_ifsc', 30)->nullable();
                $table->string('upi_id', 120)->nullable();
                $table->string('template', 30)->default('modern');
                $table->string('accent_color', 20)->default('#003B95');
                $table->string('currency', 10)->default('INR');
                $table->string('date_format', 30)->default('d M Y');
                $table->boolean('auto_issue_cod')->default(true);
                $table->boolean('e_invoice_enabled')->default(false);
                $table->text('default_notes')->nullable();
                $table->text('terms_and_conditions')->nullable();
                $table->text('footer_note')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('invoice_sequences')) {
            Schema::create('invoice_sequences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id');
                $table->string('financial_year', 12);
                $table->string('document_type', 24)->default('invoice');
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();

                $table->unique(['vendor_id', 'financial_year', 'document_type'], 'inv_seq_unique');
            });
        }

        if (!Schema::hasTable('seller_invoices')) {
            Schema::create('seller_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('public_id', 40)->unique();
                $table->string('issuer_type', 20)->default('seller');
                $table->unsignedBigInteger('vendor_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('order_code', 60)->nullable()->index();
                $table->string('document_type', 24)->default('invoice');
                $table->string('invoice_number', 40)->unique();
                $table->string('financial_year', 12);
                $table->unsignedInteger('sequence_number');
                $table->string('series_prefix', 12);
                $table->unsignedBigInteger('original_invoice_id')->nullable()->index();
                $table->string('status', 24)->default('paid');
                $table->timestamp('issued_at');
                $table->timestamp('due_at')->nullable();
                $table->string('currency', 10)->default('INR');

                // Integer paise for exact money arithmetic (no float drift)
                $table->bigInteger('subtotal_paise')->default(0);
                $table->bigInteger('discount_paise')->default(0);
                $table->bigInteger('shipping_paise')->default(0);
                $table->bigInteger('tax_paise')->default(0);
                $table->bigInteger('cgst_paise')->default(0);
                $table->bigInteger('sgst_paise')->default(0);
                $table->bigInteger('igst_paise')->default(0);
                $table->bigInteger('round_off_paise')->default(0);
                $table->bigInteger('grand_total_paise')->default(0);
                $table->bigInteger('amount_paid_paise')->default(0);
                $table->bigInteger('balance_due_paise')->default(0);

                $table->string('buyer_name', 190)->nullable();
                $table->string('buyer_email', 190)->nullable()->index();
                $table->string('buyer_phone', 40)->nullable();
                $table->string('buyer_gstin', 32)->nullable();
                $table->string('place_of_supply', 80)->nullable();
                $table->string('payment_method', 40)->nullable();
                $table->string('payment_reference', 120)->nullable();

                // Immutable snapshot & e-invoice (IRN) ready structure
                $table->longText('snapshot');
                $table->json('irn_data')->nullable();

                // Private stored PDF & tamper checksum
                $table->string('pdf_path', 255)->nullable();
                $table->string('pdf_checksum', 64)->nullable();
                $table->string('template', 30)->default('modern');
                $table->timestamps();

                $table->unique(['vendor_id', 'financial_year', 'document_type', 'sequence_number'], 'seller_inv_seq_unique');
                $table->index(['vendor_id', 'issued_at'], 'seller_inv_vendor_date_idx');
                $table->index(['vendor_id', 'status'], 'seller_inv_vendor_status_idx');
            });
        }

        if (!Schema::hasTable('seller_invoice_items')) {
            Schema::create('seller_invoice_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id')->index();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->unsignedInteger('serial_no')->default(1);
                $table->string('name', 255);
                $table->string('variant_sku', 120)->nullable();
                $table->string('hsn_code', 30)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->bigInteger('unit_price_paise')->default(0);
                $table->bigInteger('discount_paise')->default(0);
                $table->bigInteger('taxable_value_paise')->default(0);
                $table->unsignedInteger('tax_rate_bps')->default(0); // e.g., 1800 = 18.00%
                $table->bigInteger('cgst_paise')->default(0);
                $table->bigInteger('sgst_paise')->default(0);
                $table->bigInteger('igst_paise')->default(0);
                $table->bigInteger('line_total_paise')->default(0);
            });
        }

        if (!Schema::hasTable('seller_invoice_events')) {
            Schema::create('seller_invoice_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id')->index();
                $table->string('event_type', 40);
                $table->string('actor_type', 30)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->json('meta')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_invoice_events');
        Schema::dropIfExists('seller_invoice_items');
        Schema::dropIfExists('seller_invoices');
        Schema::dropIfExists('invoice_sequences');
        Schema::dropIfExists('seller_invoice_settings');
    }
};
