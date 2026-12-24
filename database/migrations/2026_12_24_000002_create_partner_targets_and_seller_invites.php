<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('seller_invite_codes')) {
            Schema::create('seller_invite_codes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reseller_id')->index();
                $table->string('code', 64)->unique();
                $table->string('label', 120)->nullable();
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->string('status', 24)->default('active')->index();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('partner_sales')) {
            Schema::create('partner_sales', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reseller_id')->index();
                $table->unsignedBigInteger('seller_invite_code_id')->nullable()->index();
                $table->string('seller_invite_code', 64)->nullable();
                $table->unsignedBigInteger('vendor_id')->unique();
                $table->string('vendor_name', 180)->nullable();
                $table->string('vendor_email', 180)->nullable();
                $table->string('plan_tier', 40)->nullable();
                $table->string('billing_cycle', 24)->nullable();
                $table->decimal('amount_inr', 12, 2)->default(0);
                $table->timestamp('credited_at')->useCurrent()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('partner_targets')) {
            Schema::create('partner_targets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reseller_id')->index();
                $table->string('assigned_by_type', 24)->default('superadmin'); // superadmin | reseller
                $table->unsignedBigInteger('assigned_by_id')->nullable()->index();
                $table->string('period_type', 24)->default('monthly'); // monthly | quarterly | yearly | custom
                $table->date('period_start')->index();
                $table->date('period_end')->index();
                $table->unsignedInteger('target_sales')->default(0);
                $table->decimal('target_revenue', 14, 2)->default(0);
                $table->string('notes', 255)->nullable();
                $table->string('status', 24)->default('active')->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('vendors')) {
            Schema::table('vendors', function (Blueprint $table) {
                if (!Schema::hasColumn('vendors', 'referred_by_reseller_id')) {
                    $table->unsignedBigInteger('referred_by_reseller_id')->nullable()->index();
                }
                if (!Schema::hasColumn('vendors', 'seller_invite_code')) {
                    $table->string('seller_invite_code', 64)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_targets');
        Schema::dropIfExists('partner_sales');
        Schema::dropIfExists('seller_invite_codes');
    }
};
