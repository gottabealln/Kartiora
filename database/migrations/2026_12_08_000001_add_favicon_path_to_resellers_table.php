<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('resellers') && !Schema::hasColumn('resellers', 'favicon_path')) {
            Schema::table('resellers', function (Blueprint $table) {
                $table->string('favicon_path', 255)->default('')->after('logo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('resellers') && Schema::hasColumn('resellers', 'favicon_path')) {
            Schema::table('resellers', function (Blueprint $table) {
                $table->dropColumn('favicon_path');
            });
        }
    }
};
