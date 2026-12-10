<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kartiora 26-Table Baseline Schema Migration
 * Matches the existing live MySQL `smartb` schema verbatim and runs cleanly on both MySQL and SQLite.
 * Every table is guarded with !Schema::hasTable() so migrating against an existing/cloned DB is 100% non-destructive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table) {
                $table->increments('id');
                $table->string('subdomain', 100)->unique();
                $table->string('name', 150);
                $table->string('business_type', 100)->default('Online Store');
                $table->string('tagline', 255)->default('');
                $table->text('bio')->nullable();
                $table->string('logo_path', 255)->nullable();
                $table->string('banner_path', 255)->nullable();
                $table->string('logo_initials', 4)->default('SB');
                $table->string('theme_primary', 7)->default('#003B95');
                $table->string('theme_accent', 7)->default('#FF7A00');
                $table->string('ui_theme', 30)->default('classic');
                $table->string('layout_order', 255)->default('products,offers_banner,highlights,policies,reviews');
                $table->boolean('verified')->default(true);
                $table->string('plan_tier', 20)->default('starter');
                $table->string('billing_cycle', 20)->default('monthly');
                $table->decimal('plan_price', 10, 2)->default(499.00);
                $table->string('status', 20)->default('active');
                $table->boolean('can_analytics')->default(false);
                $table->boolean('can_video')->default(false);
                $table->boolean('can_custom_domain')->default(false);
                $table->boolean('can_unlimited_products')->default(false);
                $table->boolean('can_multi_staff')->default(false);
                $table->boolean('can_zero_fees')->default(false);
                $table->decimal('rating', 2, 1)->default(4.9);
                $table->unsignedInteger('reviews_count')->default(0);
                $table->string('orders_fulfilled', 30)->default('0');
                $table->string('location', 150)->default('');
                $table->string('address', 255)->default('');
                $table->text('registered_address')->nullable();
                $table->string('gst_number', 40)->default('');
                $table->string('response_time', 100)->default('Replies within 2 hrs');
                $table->string('business_hours', 120)->default('Mon - Sat, 9:00 AM - 8:00 PM');
                $table->string('shipping_note', 150)->default('Fast nationwide shipping');
                $table->string('return_policy', 150)->default('14-day hassle-free returns');
                $table->string('contact_email', 150)->default('');
                $table->string('owner_email', 150)->nullable()->unique();
                $table->string('owner_name', 120)->default('');
                $table->string('password_hash', 255)->nullable();
                $table->string('phone', 50)->default('');
                $table->string('whatsapp', 50)->default('');
                $table->string('instagram', 150)->default('');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('name', 180);
                $table->string('category', 80)->default('General');
                $table->decimal('price', 10, 2)->default(0.00);
                $table->decimal('original_price', 10, 2)->nullable();
                $table->unsignedInteger('stock')->default(10);
                $table->decimal('rating', 2, 1)->default(4.9);
                $table->unsignedInteger('reviews')->default(0);
                $table->string('badge', 40)->nullable();
                $table->string('badge_type', 20)->nullable();
                $table->string('image_path', 255)->default('');
                $table->text('description')->nullable();
                $table->text('options_json')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_new_arrival')->default(false);
                $table->timestamps();
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('product_media')) {
            Schema::create('product_media', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('product_id')->index();
                $table->string('media_type', 20)->default('image');
                $table->string('media_path', 255);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('product_reviews')) {
            Schema::create('product_reviews', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('product_id')->index();
                $table->string('reviewer_name', 120);
                $table->unsignedTinyInteger('rating');
                $table->text('comment');
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('vendor_reviews')) {
            Schema::create('vendor_reviews', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('reviewer_name', 120);
                $table->unsignedTinyInteger('rating');
                $table->text('comment');
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('vendor_categories')) {
            Schema::create('vendor_categories', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('name', 100);
                $table->string('image_path', 255)->nullable();
                $table->string('description', 255)->default('');
                $table->integer('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['vendor_id', 'name']);
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('buyers')) {
            Schema::create('buyers', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 120);
                $table->string('email', 160)->unique();
                $table->string('phone', 40)->default('');
                $table->string('password_hash', 255);
                $table->string('address_line', 255)->default('');
                $table->string('city', 100)->default('');
                $table->string('state', 100)->default('');
                $table->string('pincode', 20)->default('');
                $table->string('landmark', 160)->default('');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->increments('id');
                $table->string('order_code', 32)->unique();
                $table->unsignedInteger('vendor_id')->index();
                $table->unsignedInteger('buyer_id')->nullable()->index();
                $table->string('buyer_name', 120);
                $table->string('buyer_email', 160)->default('');
                $table->string('buyer_phone', 40)->default('');
                $table->text('shipping_address');
                $table->string('city', 100)->default('');
                $table->string('state', 100)->default('');
                $table->string('pincode', 20)->default('');
                $table->string('payment_method', 32)->default('cod');
                $table->decimal('total_amount', 10, 2)->default(0.00);
                $table->string('status', 32)->default('placed');
                $table->boolean('is_opened')->default(false);
                $table->string('courier_name', 80)->default('');
                $table->string('tracking_number', 80)->default('');
                $table->string('tracking_note', 255)->default('');
                $table->timestamp('shipped_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
                $table->foreign('buyer_id')->references('id')->on('buyers')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('order_id')->index();
                $table->unsignedInteger('product_id')->nullable();
                $table->string('product_name', 180);
                $table->string('selected_options', 255)->default('');
                $table->decimal('unit_price', 10, 2)->default(0.00);
                $table->unsignedInteger('quantity')->default(1);
                $table->string('image_path', 255)->default('');
                $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('store_notifications')) {
            Schema::create('store_notifications', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('notif_type', 32)->default('new_product');
                $table->string('title', 180);
                $table->text('body');
                $table->string('target_url', 255)->default('');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('notification_subscribers')) {
            Schema::create('notification_subscribers', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('subscriber_token', 120);
                $table->string('device_label', 120)->default('Web Browser');
                $table->text('push_endpoint')->nullable();
                $table->string('push_p256dh', 255)->default('');
                $table->string('push_auth', 120)->default('');
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['vendor_id', 'subscriber_token']);
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('platform_plans')) {
            Schema::create('platform_plans', function (Blueprint $table) {
                $table->increments('id');
                $table->string('tier_key', 32)->unique();
                $table->string('label', 80);
                $table->string('subtitle', 255)->default('');
                $table->decimal('monthly_price', 10, 2)->default(999.00);
                $table->decimal('yearly_price', 10, 2)->default(832.50);
                $table->boolean('is_popular')->default(false);
                $table->timestamp('updated_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('platform_offers')) {
            Schema::create('platform_offers', function (Blueprint $table) {
                $table->increments('id');
                $table->string('code', 40)->unique();
                $table->string('title', 140);
                $table->string('discount_type', 20)->default('percent');
                $table->decimal('discount_value', 10, 2)->default(10.00);
                $table->string('applicable_tier', 32)->default('all');
                $table->date('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('show_banner')->default(false);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('platform_payments')) {
            Schema::create('platform_payments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('payment_ref', 40);
                $table->unsignedInteger('vendor_id')->nullable()->index();
                $table->string('seller_name', 150)->default('');
                $table->string('owner_email', 190)->default('');
                $table->string('store_name', 150)->default('');
                $table->string('subdomain', 100)->default('');
                $table->string('plan_tier', 40)->default('starter');
                $table->string('billing_cycle', 20)->default('monthly');
                $table->string('payment_method', 40)->default('upi');
                $table->decimal('subtotal', 10, 2)->default(0.00);
                $table->decimal('discount_amount', 10, 2)->default(0.00);
                $table->string('coupon_code', 50)->default('');
                $table->decimal('gst_amount', 10, 2)->default(0.00);
                $table->decimal('total_paid', 10, 2)->default(0.00);
                $table->string('status', 30)->default('paid');
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (!Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table) {
                $table->string('setting_key', 80)->primary();
                $table->string('setting_value', 255)->default('');
            });
        }

        if (!Schema::hasTable('support_messages')) {
            Schema::create('support_messages', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('sender_role', 20);
                $table->text('message');
                $table->boolean('is_read')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('seller_activity_logs')) {
            Schema::create('seller_activity_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('action_type', 50);
                $table->string('summary', 255);
                $table->text('details')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('vendor_loyalty_settings')) {
            Schema::create('vendor_loyalty_settings', function (Blueprint $table) {
                $table->unsignedInteger('vendor_id')->primary();
                $table->boolean('is_enabled')->default(true);
                $table->string('program_name', 120)->default('Store Rewards');
                $table->unsignedInteger('points_per_100')->default(5);
                $table->decimal('point_value_inr', 8, 2)->default(1.00);
                $table->unsignedInteger('min_redeem_points')->default(50);
                $table->unsignedTinyInteger('max_redeem_percent')->default(20);
                $table->unsignedInteger('welcome_bonus_points')->default(25);
                $table->timestamp('updated_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('buyer_loyalty_points')) {
            Schema::create('buyer_loyalty_points', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('buyer_name', 150)->default('');
                $table->string('buyer_email', 190)->default('');
                $table->string('buyer_phone', 40)->default('');
                $table->integer('points_balance')->default(0);
                $table->integer('lifetime_earned')->default(0);
                $table->integer('lifetime_redeemed')->default(0);
                $table->timestamp('updated_at')->useCurrent();
                $table->unique(['vendor_id', 'buyer_phone']);
            });
        }

        if (!Schema::hasTable('loyalty_transactions')) {
            Schema::create('loyalty_transactions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('vendor_id')->index();
                $table->string('buyer_phone', 40)->default('');
                $table->string('buyer_name', 150)->default('');
                $table->string('txn_type', 20)->default('earn');
                $table->integer('points')->default(0);
                $table->string('order_code', 40)->default('');
                $table->string('note', 255)->default('');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('resellers')) {
            Schema::create('resellers', function (Blueprint $table) {
                $table->increments('id');
                $table->string('reseller_code', 32)->unique();
                $table->unsignedInteger('parent_reseller_id')->nullable();
                $table->string('level_type', 30)->default('individual');
                $table->string('name', 150);
                $table->string('business_name', 180);
                $table->string('email', 190)->unique();
                $table->string('password_hash', 255);
                $table->string('phone', 40)->default('');
                $table->string('address', 255)->default('');
                $table->string('website_url', 255)->default('');
                $table->string('custom_domain', 190)->default('');
                $table->string('domain_status', 30)->default('pending');
                $table->string('logo_path', 255)->default('');
                $table->string('theme_primary', 16)->default('#003B95');
                $table->string('theme_accent', 16)->default('#FF7A00');
                $table->boolean('white_label_enabled')->default(true);
                $table->decimal('wallet_balance', 12, 2)->default(0.00);
                $table->decimal('min_wallet_balance', 10, 2)->default(1000.00);
                $table->decimal('kartiora_share_pct', 5, 2)->default(60.00);
                $table->string('status', 30)->default('pending');
                $table->timestamp('last_login_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('reseller_plans_pricing')) {
            Schema::create('reseller_plans_pricing', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('reseller_id');
                $table->string('plan_key', 30);
                $table->decimal('selling_monthly_price', 10, 2)->default(999.00);
                $table->decimal('selling_yearly_price', 10, 2)->default(9990.00);
                $table->unique(['reseller_id', 'plan_key']);
            });
        }

        if (!Schema::hasTable('reseller_customers')) {
            Schema::create('reseller_customers', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('reseller_id')->index();
                $table->string('customer_name', 150);
                $table->string('business_name', 180);
                $table->string('email', 190);
                $table->string('phone', 40)->default('');
                $table->string('domain_name', 190)->default('');
                $table->string('plan_key', 30)->default('explorer');
                $table->string('billing_cycle', 20)->default('monthly');
                $table->decimal('base_price', 10, 2)->default(999.00);
                $table->decimal('selling_price', 10, 2)->default(999.00);
                $table->decimal('kartiora_share', 10, 2)->default(599.40);
                $table->decimal('reseller_base_share', 10, 2)->default(399.60);
                $table->decimal('reseller_markup', 10, 2)->default(0.00);
                $table->decimal('reseller_total_earning', 10, 2)->default(399.60);
                $table->decimal('gst_amount', 10, 2)->default(179.82);
                $table->decimal('total_charged', 10, 2)->default(1178.82);
                $table->string('status', 30)->default('active');
                $table->date('starts_at')->nullable();
                $table->date('expires_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('reseller_wallet_txns')) {
            Schema::create('reseller_wallet_txns', function (Blueprint $table) {
                $table->increments('id');
                $table->string('txn_code', 40)->unique();
                $table->unsignedInteger('reseller_id')->index();
                $table->string('txn_type', 20);
                $table->decimal('amount', 12, 2);
                $table->decimal('balance_before', 12, 2)->default(0.00);
                $table->decimal('balance_after', 12, 2)->default(0.00);
                $table->string('description', 255)->default('');
                $table->unsignedInteger('related_customer_id')->nullable();
                $table->string('created_by', 80)->default('system');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('reseller_staff')) {
            Schema::create('reseller_staff', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('reseller_id')->index();
                $table->string('name', 150);
                $table->string('email', 190)->unique();
                $table->string('password_hash', 255);
                $table->string('role_label', 80)->default('Sales Executive');
                $table->boolean('perm_customers')->default(true);
                $table->boolean('perm_sales')->default(true);
                $table->boolean('perm_wallet')->default(false);
                $table->boolean('perm_marketing')->default(true);
                $table->boolean('perm_reports')->default(false);
                $table->string('status', 20)->default('active');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('reseller_client_messages')) {
            Schema::create('reseller_client_messages', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('reseller_id')->index();
                $table->unsignedInteger('customer_id')->index();
                $table->string('sender_role', 20)->default('client');
                $table->text('message');
                $table->boolean('is_read')->default(false);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Baseline migration intentionally preserves existing production data on rollback.
    }
};
