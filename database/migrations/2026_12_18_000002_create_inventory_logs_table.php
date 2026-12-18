<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'sku')) {
                $table->string('sku', 60)->nullable()->after('name');
            }
            if (!Schema::hasColumn('products', 'low_stock_threshold')) {
                $table->integer('low_stock_threshold')->default(5)->after('stock');
            }
        });

        if (!Schema::hasTable('inventory_logs')) {
            Schema::create('inventory_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id');
                $table->unsignedBigInteger('product_id');
                $table->integer('change_qty');
                $table->integer('previous_stock')->default(0);
                $table->integer('new_stock')->default(0);
                $table->string('reason', 40)->default('manual_adjustment');
                $table->string('notes', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['vendor_id', 'created_at']);
                $table->index('product_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_logs');
        Schema::table('products', function (Blueprint $table) {
            foreach (['low_stock_threshold', 'sku'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
