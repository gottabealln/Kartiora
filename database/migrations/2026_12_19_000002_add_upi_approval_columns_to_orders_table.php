<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'upi_utr')) {
                $table->string('upi_utr', 80)->nullable()->after('payment_ref');
            }
            if (!Schema::hasColumn('orders', 'upi_approval_status')) {
                $table->string('upi_approval_status', 20)->default('not_required')->after('upi_utr')->index();
            }
            if (!Schema::hasColumn('orders', 'upi_flag_note')) {
                $table->string('upi_flag_note', 255)->nullable()->after('upi_approval_status');
            }
            if (!Schema::hasColumn('orders', 'upi_approved_at')) {
                $table->timestamp('upi_approved_at')->nullable()->after('upi_flag_note');
            }
            if (!Schema::hasColumn('orders', 'buyer_notified_at')) {
                $table->timestamp('buyer_notified_at')->nullable()->after('upi_approved_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['buyer_notified_at', 'upi_approved_at', 'upi_flag_note', 'upi_approval_status', 'upi_utr'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
