<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        if (DB::getDriverName() === 'mysql') {
            $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            return !empty($rows);
        }
        return false;
    }

    public function up(): void
    {
        if (Schema::hasTable('resellers') && !$this->hasIndex('resellers', 'idx_resellers_parent')) {
            Schema::table('resellers', function (Blueprint $table) {
                $table->index('parent_reseller_id', 'idx_resellers_parent');
            });
        }

        if (Schema::hasTable('products') && !$this->hasIndex('products', 'idx_products_vendor_active')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['vendor_id', 'is_active'], 'idx_products_vendor_active');
            });
        }

        if (Schema::hasTable('orders') && !$this->hasIndex('orders', 'idx_orders_vendor_status_created')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index(['vendor_id', 'status', 'created_at'], 'idx_orders_vendor_status_created');
            });
        }

        if (Schema::hasTable('reseller_customers') && !$this->hasIndex('reseller_customers', 'idx_rc_reseller_status')) {
            Schema::table('reseller_customers', function (Blueprint $table) {
                $table->index(['reseller_id', 'status'], 'idx_rc_reseller_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('resellers') && $this->hasIndex('resellers', 'idx_resellers_parent')) {
            Schema::table('resellers', fn (Blueprint $t) => $t->dropIndex('idx_resellers_parent'));
        }
        if (Schema::hasTable('products') && $this->hasIndex('products', 'idx_products_vendor_active')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropIndex('idx_products_vendor_active'));
        }
        if (Schema::hasTable('orders') && $this->hasIndex('orders', 'idx_orders_vendor_status_created')) {
            Schema::table('orders', fn (Blueprint $t) => $t->dropIndex('idx_orders_vendor_status_created'));
        }
        if (Schema::hasTable('reseller_customers') && $this->hasIndex('reseller_customers', 'idx_rc_reseller_status')) {
            Schema::table('reseller_customers', fn (Blueprint $t) => $t->dropIndex('idx_rc_reseller_status'));
        }
    }
};
