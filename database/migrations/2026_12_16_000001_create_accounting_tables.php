<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounting_users')) {
            Schema::create('accounting_users', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('email', 160)->unique();
                $table->string('password_hash', 255);
                $table->enum('role', ['accountant', 'accounts_manager', 'auditor'])->default('accountant');
                $table->enum('status', ['active', 'suspended'])->default('active');
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();
                $table->index(['role', 'status']);
            });
        }

        if (!Schema::hasTable('accounting_accounts')) {
            Schema::create('accounting_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120);
                $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense']);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['type', 'is_active']);
            });
        }

        if (!Schema::hasTable('accounting_periods')) {
            Schema::create('accounting_periods', function (Blueprint $table) {
                $table->id();
                $table->string('period_ym', 7)->unique(); // YYYY-MM
                $table->enum('status', ['open', 'closed'])->default('open');
                $table->string('closed_by_type', 30)->nullable();
                $table->unsignedBigInteger('closed_by_id')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('accounting_journal_entries')) {
            Schema::create('accounting_journal_entries', function (Blueprint $table) {
                $table->id();
                $table->string('entry_no', 40)->unique();
                $table->date('entry_date');
                $table->string('period_ym', 7);
                $table->string('source_type', 40); // order, invoice, invoice_payment, payout, adjustment, refund, expense, reversal
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('idempotency_key', 120)->nullable()->unique();
                $table->string('description', 255);
                $table->unsignedBigInteger('reverses_entry_id')->nullable();
                $table->string('created_by_type', 30)->default('system');
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['entry_date', 'period_ym']);
                $table->index(['source_type', 'source_id']);
                $table->index('reverses_entry_id');
            });
        }

        if (!Schema::hasTable('accounting_journal_lines')) {
            Schema::create('accounting_journal_lines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('journal_entry_id');
                $table->unsignedBigInteger('account_id');
                $table->string('party_type', 30)->nullable(); // reseller, client
                $table->unsignedBigInteger('party_id')->nullable();
                $table->bigInteger('debit_paise')->default(0);
                $table->bigInteger('credit_paise')->default(0);
                $table->string('currency', 8)->default('INR');
                $table->string('memo', 255)->nullable();

                $table->foreign('journal_entry_id')->references('id')->on('accounting_journal_entries')->onDelete('cascade');
                $table->foreign('account_id')->references('id')->on('accounting_accounts');
                $table->index(['party_type', 'party_id']);
                $table->index('account_id');
            });
        }

        if (!Schema::hasTable('accounting_payout_batches')) {
            Schema::create('accounting_payout_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_code', 40)->unique();
                $table->enum('status', ['draft', 'pending_approval', 'approved', 'paid', 'partial', 'failed', 'rejected'])->default('pending_approval');
                $table->bigInteger('total_gross_paise')->default(0);
                $table->bigInteger('total_tds_paise')->default(0);
                $table->bigInteger('total_net_paise')->default(0);
                $table->string('currency', 8)->default('INR');
                $table->string('created_by_type', 30);
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->string('approved_by_type', 30)->nullable();
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('accounting_payout_items')) {
            Schema::create('accounting_payout_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id');
                $table->unsignedBigInteger('reseller_id');
                $table->bigInteger('gross_paise')->default(0);
                $table->bigInteger('tds_paise')->default(0);
                $table->bigInteger('net_paise')->default(0);
                $table->bigInteger('paid_paise')->default(0);
                $table->enum('status', ['pending', 'approved', 'paid', 'partial', 'failed', 'rejected'])->default('pending');
                $table->string('payment_method', 40)->nullable();
                $table->string('utr_reference', 120)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('proof_path', 255)->nullable();
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->text('failure_reason')->nullable();
                $table->timestamps();

                $table->foreign('batch_id')->references('id')->on('accounting_payout_batches')->onDelete('cascade');
                $table->index(['reseller_id', 'status']);
            });
        }

        if (!Schema::hasTable('accounting_adjustments')) {
            Schema::create('accounting_adjustments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reseller_id');
                $table->enum('type', ['bonus', 'penalty', 'correction']);
                $table->bigInteger('amount_paise'); // positive = credit to reseller, negative = debit from reseller
                $table->string('currency', 8)->default('INR');
                $table->text('reason');
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->string('created_by_type', 30);
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->string('approved_by_type', 30)->nullable();
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->timestamps();
                $table->index(['reseller_id', 'status']);
            });
        }

        if (!Schema::hasTable('accounting_invoices')) {
            Schema::create('accounting_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_no', 40)->unique();
                $table->enum('doc_type', ['invoice', 'credit_note', 'debit_note'])->default('invoice');
                $table->unsignedBigInteger('vendor_id'); // Client = Vendor
                $table->date('issue_date');
                $table->date('due_date');
                $table->string('place_of_supply_state', 10)->default('KL');
                $table->string('client_gstin', 20)->nullable();
                $table->bigInteger('subtotal_paise')->default(0);
                $table->bigInteger('cgst_paise')->default(0);
                $table->bigInteger('sgst_paise')->default(0);
                $table->bigInteger('igst_paise')->default(0);
                $table->bigInteger('total_paise')->default(0);
                $table->bigInteger('paid_paise')->default(0);
                $table->string('currency', 8)->default('INR');
                $table->enum('status', ['draft', 'sent', 'partial', 'paid', 'overdue', 'void'])->default('sent');
                $table->boolean('is_recurring')->default(false);
                $table->string('recurring_cycle', 20)->nullable(); // monthly, yearly
                $table->timestamp('last_reminder_at')->nullable();
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->text('notes')->nullable();
                $table->string('created_by_type', 30)->default('system');
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'status']);
                $table->index(['due_date', 'status']);
            });
        }

        if (!Schema::hasTable('accounting_invoice_items')) {
            Schema::create('accounting_invoice_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id');
                $table->string('description', 255);
                $table->string('hsn_sac', 20)->default('998314');
                $table->integer('quantity')->default(1);
                $table->bigInteger('unit_price_paise')->default(0);
                $table->integer('gst_rate_bps')->default(1800); // 18.00%
                $table->bigInteger('line_total_paise')->default(0);

                $table->foreign('invoice_id')->references('id')->on('accounting_invoices')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('accounting_client_payments')) {
            Schema::create('accounting_client_payments', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_no', 40)->unique();
                $table->unsignedBigInteger('invoice_id');
                $table->unsignedBigInteger('vendor_id');
                $table->bigInteger('amount_paise');
                $table->string('currency', 8)->default('INR');
                $table->string('payment_method', 40)->default('upi');
                $table->string('reference_no', 120)->nullable();
                $table->date('payment_date');
                $table->string('idempotency_key', 120)->nullable()->unique();
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->string('created_by_type', 30)->default('system');
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('invoice_id')->references('id')->on('accounting_invoices')->onDelete('cascade');
                $table->index(['vendor_id', 'payment_date']);
            });
        }

        if (!Schema::hasTable('accounting_reconciliations')) {
            Schema::create('accounting_reconciliations', function (Blueprint $table) {
                $table->id();
                $table->string('batch_id', 40);
                $table->date('txn_date');
                $table->string('reference', 120);
                $table->bigInteger('amount_paise');
                $table->string('currency', 8)->default('INR');
                $table->string('matched_type', 40)->nullable(); // client_payment, payout_item, order
                $table->unsignedBigInteger('matched_id')->nullable();
                $table->enum('status', ['matched', 'unmatched', 'disputed'])->default('unmatched');
                $table->text('notes')->nullable();
                $table->string('created_by_type', 30)->default('system');
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->timestamps();
                $table->index(['status', 'txn_date']);
                $table->index('reference');
            });
        }

        if (!Schema::hasTable('accounting_tax_profiles')) {
            Schema::create('accounting_tax_profiles', function (Blueprint $table) {
                $table->id();
                $table->enum('party_type', ['reseller', 'client']);
                $table->unsignedBigInteger('party_id');
                $table->string('gstin', 20)->nullable();
                $table->string('state_code', 10)->default('KL');
                $table->text('pan_encrypted')->nullable();
                $table->text('bank_account_encrypted')->nullable();
                $table->text('ifsc_encrypted')->nullable();
                $table->string('bank_name', 120)->nullable();
                $table->timestamps();
                $table->unique(['party_type', 'party_id']);
            });
        }

        if (!Schema::hasTable('accounting_expenses')) {
            Schema::create('accounting_expenses', function (Blueprint $table) {
                $table->id();
                $table->string('category', 80);
                $table->string('vendor_name', 140);
                $table->bigInteger('amount_paise');
                $table->string('currency', 8)->default('INR');
                $table->date('expense_date');
                $table->string('receipt_path', 255)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->string('created_by_type', 30)->default('system');
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->timestamps();
                $table->index(['expense_date', 'category']);
            });
        }

        if (!Schema::hasTable('accounting_audit_logs')) {
            Schema::create('accounting_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('actor_type', 30);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_role', 30)->nullable();
                $table->string('action', 80);
                $table->string('target_type', 50)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->json('before_json')->nullable();
                $table->json('after_json')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['action', 'created_at']);
                $table->index(['target_type', 'target_id']);
            });
        }

        if (!Schema::hasTable('accounting_settings')) {
            Schema::create('accounting_settings', function (Blueprint $table) {
                $table->string('key', 80)->primary();
                $table->string('value', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_settings');
        Schema::dropIfExists('accounting_audit_logs');
        Schema::dropIfExists('accounting_expenses');
        Schema::dropIfExists('accounting_tax_profiles');
        Schema::dropIfExists('accounting_reconciliations');
        Schema::dropIfExists('accounting_client_payments');
        Schema::dropIfExists('accounting_invoice_items');
        Schema::dropIfExists('accounting_invoices');
        Schema::dropIfExists('accounting_adjustments');
        Schema::dropIfExists('accounting_payout_items');
        Schema::dropIfExists('accounting_payout_batches');
        Schema::dropIfExists('accounting_journal_lines');
        Schema::dropIfExists('accounting_journal_entries');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('accounting_accounts');
        Schema::dropIfExists('accounting_users');
    }
};
