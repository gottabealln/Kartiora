<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('store_settings')) {
            Schema::create('store_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->unique();
                $table->longText('settings')->nullable();
                $table->longText('legacy_unmapped')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('store_theme_editor_settings')) {
            Schema::create('store_theme_editor_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id');
                $table->string('theme_key', 80);
                $table->string('status', 16)->default('draft'); // draft | published
                $table->longText('settings')->nullable();
                $table->string('schema_version', 16)->default('1');
                $table->unsignedInteger('version')->default(1);
                $table->string('etag', 64)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['store_id', 'theme_key', 'status'], 'stes_store_theme_status_uniq');
                $table->index(['store_id', 'theme_key'], 'stes_store_theme_idx');
            });
        }

        if (!Schema::hasTable('store_theme_history')) {
            Schema::create('store_theme_history', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id');
                $table->string('theme_key', 80);
                $table->unsignedInteger('version_number');
                $table->string('label', 140)->nullable();
                $table->longText('snapshot');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['store_id', 'theme_key', 'version_number'], 'sth_store_theme_ver_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_theme_history');
        Schema::dropIfExists('store_theme_editor_settings');
        Schema::dropIfExists('store_settings');
    }
};
