<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vendors')) {
            Schema::table('vendors', function (Blueprint $table) {
                if (!Schema::hasColumn('vendors', 'returns_enabled')) {
                    $table->boolean('returns_enabled')->default(true);
                }
                if (!Schema::hasColumn('vendors', 'return_window_days')) {
                    $table->unsignedSmallInteger('return_window_days')->default(7);
                }
            });
        }

        if (!Schema::hasTable('return_requests')) {
            Schema::create('return_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('order_code', 40)->index();
                $table->unsignedBigInteger('buyer_id')->nullable()->index();
                $table->string('buyer_name', 120);
                $table->string('buyer_email', 160)->nullable();
                $table->string('buyer_phone', 40);
                $table->string('request_type', 20)->default('replace'); // return | replace
                $table->string('reason', 160);
                $table->text('details')->nullable();
                $table->string('photo_path', 500)->nullable();
                $table->string('video_path', 500)->nullable();
                $table->string('status', 40)->default('requested');
                $table->text('seller_note')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('return_requests');
        if (Schema::hasTable('vendors')) {
            Schema::table('vendors', function (Blueprint $table) {
                if (Schema::hasColumn('vendors', 'returns_enabled')) {
                    $table->dropColumn('returns_enabled');
                }
                if (Schema::hasColumn('vendors', 'return_window_days')) {
                    $table->dropColumn('return_window_days');
                }
            });
        }
    }
};
