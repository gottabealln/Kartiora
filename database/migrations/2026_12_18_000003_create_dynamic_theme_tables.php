<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('themes')) {
            Schema::create('themes', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 80);
                $table->string('name', 120);
                $table->string('version', 32);
                $table->string('contract', 16)->default('1');
                $table->enum('status', ['draft', 'active', 'disabled'])->default('draft');
                $table->json('manifest');
                $table->string('preview_path', 255)->nullable();
                $table->string('checksum', 64);
                $table->boolean('is_default')->default(false);
                $table->string('uploaded_by', 120)->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();

                $table->unique(['slug', 'version'], 'themes_slug_version_unique');
                $table->index(['status', 'is_default']);
            });
        }

        if (Schema::hasTable('vendors') && !Schema::hasColumn('vendors', 'theme_id')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->unsignedBigInteger('theme_id')->nullable()->after('ui_theme');
                $table->index('theme_id', 'idx_vendors_theme_id');
            });
        }

        if (!Schema::hasTable('store_theme_settings')) {
            Schema::create('store_theme_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id'); // vendors.id
                $table->unsignedBigInteger('theme_id');
                $table->json('settings');
                $table->timestamps();

                $table->unique(['store_id', 'theme_id'], 'sts_store_theme_unique');
                $table->foreign('theme_id')->references('id')->on('themes')->onDelete('cascade');
                $table->index('store_id');
            });
        }

        if (!Schema::hasTable('theme_install_logs')) {
            Schema::create('theme_install_logs', function (Blueprint $table) {
                $table->id();
                $table->string('uploaded_by', 120)->nullable();
                $table->string('slug', 80)->nullable();
                $table->string('version', 32)->nullable();
                $table->enum('result', ['success', 'failed'])->default('failed');
                $table->json('errors')->nullable();
                $table->json('warnings')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['slug', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_install_logs');
        Schema::dropIfExists('store_theme_settings');
        if (Schema::hasTable('vendors') && Schema::hasColumn('vendors', 'theme_id')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->dropIndex('idx_vendors_theme_id');
                $table->dropColumn('theme_id');
            });
        }
        Schema::dropIfExists('themes');
    }
};
