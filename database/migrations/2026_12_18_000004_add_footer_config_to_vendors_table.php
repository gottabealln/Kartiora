<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('vendors', 'footer_config')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->json('footer_config')->nullable()->after('return_policy');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('vendors', 'footer_config')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->dropColumn('footer_config');
            });
        }
    }
};
