<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'upi_screenshot_path')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('upi_screenshot_path', 255)->nullable()->after('upi_utr');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'upi_screenshot_path')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('upi_screenshot_path');
            });
        }
    }
};
