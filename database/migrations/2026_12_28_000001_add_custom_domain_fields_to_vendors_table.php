<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vendors')) {
            return;
        }

        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'custom_domain')) {
                $table->string('custom_domain', 190)->nullable()->unique()->after('subdomain');
            }
            if (!Schema::hasColumn('vendors', 'custom_domain_status')) {
                $table->string('custom_domain_status', 32)->default('none')->after('custom_domain');
            }
            if (!Schema::hasColumn('vendors', 'custom_domain_verified_at')) {
                $table->timestamp('custom_domain_verified_at')->nullable()->after('custom_domain_status');
            }
            if (!Schema::hasColumn('vendors', 'custom_domain_error')) {
                $table->string('custom_domain_error', 255)->nullable()->after('custom_domain_verified_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('vendors')) {
            return;
        }

        Schema::table('vendors', function (Blueprint $table) {
            $cols = [];
            foreach (['custom_domain', 'custom_domain_status', 'custom_domain_verified_at', 'custom_domain_error'] as $col) {
                if (Schema::hasColumn('vendors', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                if (in_array('custom_domain', $cols, true)) {
                    try {
                        $table->dropUnique(['custom_domain']);
                    } catch (\Throwable) {
                        // Index may already be absent on SQLite/older schemas
                    }
                }
                $table->dropColumn($cols);
            }
        });
    }
};
