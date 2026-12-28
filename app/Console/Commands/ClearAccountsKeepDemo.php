<?php

namespace App\Console\Commands;

use App\Models\Vendor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClearAccountsKeepDemo extends Command
{
    protected $signature = 'kartiora:clear-accounts-keep-demo {--force : Confirm clearing all non-demo accounts}';

    protected $description = 'Clear all seller, buyer, partner, and transactional accounts while preserving only the Aurelia Living demo store.';

    public function handle(): int
    {
        if (!$this->option('force')) {
            $this->error('Refusing to run without --force. Pass --force to clear all non-demo accounts.');
            return self::FAILURE;
        }

        $demoIds = Vendor::demoIds();
        if (empty($demoIds)) {
            $this->error('Aurelia Living demo account (aurelialiving / demo@aurelialiving.com) not found. Aborting without deleting anything.');
            return self::FAILURE;
        }

        $demoVendor = Vendor::find($demoIds[0]);
        $this->info("Preserving Demo Account: #{$demoVendor->id} {$demoVendor->name} ({$demoVendor->subdomain} / {$demoVendor->owner_email})");

        $isMysql = DB::getDriverName() === 'mysql';
        if ($isMysql) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            // 1. Delete all non-demo sellers & their catalog/theme records (keep Aurelia Living intact)
            $vendorScopedKeepDemo = [
                'products'            => 'vendor_id',
                'vendor_categories'   => 'vendor_id',
                'product_reviews'     => 'vendor_id',
                'store_theme_settings'=> 'store_id',
                'storefront_drafts'   => 'vendor_id',
                'storefront_versions' => 'vendor_id',
                'vendor_staff'        => 'vendor_id',
            ];

            foreach ($vendorScopedKeepDemo as $table => $col) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $col)) {
                    $deleted = DB::table($table)->whereNotIn($col, $demoIds)->delete();
                    $this->line("  - {$table}: deleted {$deleted} non-demo rows");
                }
            }

            if (Schema::hasTable('product_media') && Schema::hasTable('products')) {
                $demoProductIds = DB::table('products')->whereIn('vendor_id', $demoIds)->pluck('id')->all();
                $deleted = empty($demoProductIds)
                    ? DB::table('product_media')->delete()
                    : DB::table('product_media')->whereNotIn('product_id', $demoProductIds)->delete();
                $this->line("  - product_media: deleted {$deleted} non-demo rows");
            }

            $deletedVendors = DB::table('vendors')->whereNotIn('id', $demoIds)->delete();
            $this->line("  - vendors: deleted {$deletedVendors} non-demo seller accounts");

            // 2. Clear all non-demo user accounts, orders, payments, partners, tickets & accounting transactions
            $tablesToClear = [
                // Orders, invoices, payments, loyalty, logs
                'order_items',
                'orders',
                'seller_invoice_items',
                'seller_invoices',
                'platform_payments',
                'seller_activity_logs',
                'inventory_logs',
                'return_requests',
                'loyalty_transactions',
                'buyer_loyalty_points',
                'store_notifications',
                'notification_subscribers',
                'support_messages',
                // Buyers
                'buyer_addresses',
                'buyers',
                // Channel partners & hierarchy
                'partner_sales',
                'partner_seller_invites',
                'partner_targets',
                'partner_expenses',
                'commission_ledger',
                'reseller_wallet_txns',
                'reseller_support_messages',
                'invite_redemptions',
                'invite_code_attempts',
                'invite_codes',
                'hierarchy_audit_logs',
                'reseller_invites',
                'reseller_customers',
                'reseller_staff',
                'resellers',
                // Support tickets & notifications
                'support_ticket_attachments',
                'support_ticket_messages',
                'support_ticket_events',
                'support_ticket_links',
                'support_notifications',
                'support_tickets',
                'support_agents',
                // Accounting transactional data (keeps chart of accounts)
                'accounting_payout_items',
                'accounting_payout_batches',
                'accounting_payments',
                'accounting_invoices',
                'accounting_adjustments',
                'accounting_journal_lines',
                'accounting_journal_entries',
                'accounting_expenses',
                'accounting_reconciliation_items',
                'accounting_tax_profiles',
                'accounting_users',
            ];

            foreach ($tablesToClear as $table) {
                if (Schema::hasTable($table)) {
                    $deleted = DB::table($table)->delete();
                    if ($deleted > 0) {
                        $this->line("  - {$table}: cleared {$deleted} rows");
                    }
                }
            }
        } finally {
            if ($isMysql) {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        $demoProductsCount = Schema::hasTable('products')
            ? DB::table('products')->whereIn('vendor_id', $demoIds)->count()
            : 0;

        $this->info("Done! Only Demo Account \"{$demoVendor->name}\" ({$demoProductsCount} products) remains, and it is excluded from Super Admin analytics.");
        return self::SUCCESS;
    }
}
