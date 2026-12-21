<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'upi_id')) {
                $table->string('upi_id', 120)->nullable()->after('footer_config');
            }
            if (!Schema::hasColumn('vendors', 'upi_payee_name')) {
                $table->string('upi_payee_name', 120)->nullable()->after('upi_id');
            }
            if (!Schema::hasColumn('vendors', 'upi_enabled')) {
                $table->boolean('upi_enabled')->default(true)->after('upi_payee_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            foreach (['upi_enabled', 'upi_payee_name', 'upi_id'] as $col) {
                if (Schema::hasColumn('vendors', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
