<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            if (!Schema::hasColumn('resellers', 'permanent_invite_code')) {
                $table->string('permanent_invite_code', 32)->nullable()->after('tier_id');
            }
            if (!Schema::hasColumn('resellers', 'permanent_invite_id')) {
                $table->unsignedBigInteger('permanent_invite_id')->nullable()->after('permanent_invite_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            if (Schema::hasColumn('resellers', 'permanent_invite_id')) {
                $table->dropColumn('permanent_invite_id');
            }
            if (Schema::hasColumn('resellers', 'permanent_invite_code')) {
                $table->dropColumn('permanent_invite_code');
            }
        });
    }
};
