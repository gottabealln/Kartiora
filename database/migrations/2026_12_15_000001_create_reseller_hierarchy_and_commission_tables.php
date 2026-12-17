<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tiers')) {
            Schema::create('tiers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60);
                $table->unsignedSmallInteger('level')->unique(); // 0 = Kartiora root, 1 = A, 2 = B, 3 = C...
                $table->decimal('share_percent', 5, 2)->default(0);
                $table->unsignedInteger('max_children')->nullable(); // null = unlimited
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            DB::table('tiers')->insert([
                ['name' => 'Kartiora', 'level' => 0, 'share_percent' => 10.00, 'max_children' => null, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'A Tier',   'level' => 1, 'share_percent' => 50.00, 'max_children' => null, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'B Tier',   'level' => 2, 'share_percent' => 15.00, 'max_children' => null, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'C Tier',   'level' => 3, 'share_percent' => 25.00, 'max_children' => null, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Schema::hasTable('resellers')) {
            Schema::table('resellers', function (Blueprint $table) {
                if (!Schema::hasColumn('resellers', 'tier_id')) {
                    $table->unsignedBigInteger('tier_id')->nullable()->index();
                }
                if (!Schema::hasColumn('resellers', 'joined_at')) {
                    $table->timestamp('joined_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'cost_price')) {
                    $table->decimal('cost_price', 10, 2)->nullable();
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'profit_paise')) {
                    $table->unsignedBigInteger('profit_paise')->nullable();
                }
            });
        }

        if (!Schema::hasTable('reseller_closure')) {
            Schema::create('reseller_closure', function (Blueprint $table) {
                $table->unsignedBigInteger('ancestor_id');
                $table->unsignedBigInteger('descendant_id');
                $table->unsignedSmallInteger('depth')->default(0);

                $table->primary(['ancestor_id', 'descendant_id']);
                $table->index('descendant_id');
                $table->index('depth');
            });
        }

        if (!Schema::hasTable('commission_ledger')) {
            Schema::create('commission_ledger', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('reseller_id')->nullable()->index(); // null = Kartiora root
                $table->unsignedBigInteger('tier_id')->index();
                $table->decimal('percent_applied', 5, 2);
                $table->unsignedBigInteger('pool_paise');
                $table->bigInteger('amount_paise'); // integer paise
                $table->string('status', 24)->default('pending')->index(); // pending|approved|paid|reversed
                $table->string('note', 255)->nullable();
                $table->timestamps();

                $table->unique(['order_id', 'tier_id']);
            });
        }

        if (!Schema::hasTable('reseller_payouts')) {
            Schema::create('reseller_payouts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reseller_id')->index();
                $table->unsignedBigInteger('amount_paise');
                $table->string('reference', 120)->nullable();
                $table->string('status', 24)->default('paid'); // pending|paid|failed
                $table->string('paid_by', 120)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hierarchy_audit_logs')) {
            Schema::create('hierarchy_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('actor_type', 40); // superadmin|reseller|system
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('action', 80)->index();
                $table->string('target_type', 60);
                $table->unsignedBigInteger('target_id')->nullable();
                $table->longText('old_values')->nullable();
                $table->longText('new_values')->nullable();
                $table->string('ip', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('invite_codes')) {
            Schema::create('invite_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code_hash', 128)->unique();
                $table->string('code_prefix', 8)->nullable();
                $table->string('issuer_type', 24)->default('superadmin'); // superadmin|reseller
                $table->unsignedBigInteger('issuer_id')->nullable()->index();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->unsignedBigInteger('tier_id')->index();
                $table->unsignedInteger('max_uses')->default(1);
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamp('expires_at')->nullable()->index();
                $table->string('status', 24)->default('active')->index(); // active|used|revoked|expired
                $table->string('bound_email', 180)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('invite_redemptions')) {
            Schema::create('invite_redemptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('code_id')->index();
                $table->unsignedBigInteger('reseller_id')->index();
                $table->timestamp('redeemed_at')->useCurrent();
                $table->string('ip', 64)->nullable();
            });
        }

        if (!Schema::hasTable('invite_code_attempts')) {
            Schema::create('invite_code_attempts', function (Blueprint $table) {
                $table->id();
                $table->string('ip', 64)->index();
                $table->string('email', 180)->nullable()->index();
                $table->boolean('success')->default(false);
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invite_code_attempts');
        Schema::dropIfExists('invite_redemptions');
        Schema::dropIfExists('invite_codes');
        Schema::dropIfExists('hierarchy_audit_logs');
        Schema::dropIfExists('reseller_payouts');
        Schema::dropIfExists('commission_ledger');
        Schema::dropIfExists('reseller_closure');
        Schema::dropIfExists('tiers');
    }
};
