<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('resellers')) {
            return;
        }

        Schema::table('resellers', function (Blueprint $table) {
            if (!Schema::hasColumn('resellers', 'pan_number')) {
                $table->string('pan_number', 20)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('resellers', 'id_proof_type')) {
                $table->string('id_proof_type', 40)->nullable()->after('pan_number');
            }
            if (!Schema::hasColumn('resellers', 'id_proof_number')) {
                $table->string('id_proof_number', 60)->nullable()->after('id_proof_type');
            }
            if (!Schema::hasColumn('resellers', 'passport_photo_path')) {
                $table->string('passport_photo_path', 255)->nullable()->after('id_proof_number');
            }
            if (!Schema::hasColumn('resellers', 'bank_account_holder')) {
                $table->string('bank_account_holder', 120)->nullable()->after('passport_photo_path');
            }
            if (!Schema::hasColumn('resellers', 'bank_name')) {
                $table->string('bank_name', 120)->nullable()->after('bank_account_holder');
            }
            if (!Schema::hasColumn('resellers', 'bank_account_number')) {
                $table->string('bank_account_number', 40)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('resellers', 'bank_ifsc')) {
                $table->string('bank_ifsc', 20)->nullable()->after('bank_account_number');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('resellers')) {
            return;
        }

        Schema::table('resellers', function (Blueprint $table) {
            $cols = [
                'pan_number', 'id_proof_type', 'id_proof_number', 'passport_photo_path',
                'bank_account_holder', 'bank_name', 'bank_account_number', 'bank_ifsc',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('resellers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
