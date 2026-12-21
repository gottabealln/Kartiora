<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'razorpay_enabled')) {
                $table->boolean('razorpay_enabled')->default(false)->after('upi_enabled');
            }
            if (!Schema::hasColumn('vendors', 'razorpay_mode')) {
                $table->string('razorpay_mode', 10)->default('test')->after('razorpay_enabled');
            }
            if (!Schema::hasColumn('vendors', 'razorpay_key_id')) {
                $table->string('razorpay_key_id', 120)->nullable()->after('razorpay_mode');
            }
            if (!Schema::hasColumn('vendors', 'razorpay_key_secret_enc')) {
                $table->text('razorpay_key_secret_enc')->nullable()->after('razorpay_key_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            foreach (['razorpay_key_secret_enc', 'razorpay_key_id', 'razorpay_mode', 'razorpay_enabled'] as $col) {
                if (Schema::hasColumn('vendors', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
